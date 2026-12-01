<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Core\Auth\GlobalAuthorization;
use App\Core\Auth\LoginThrottle;
use App\Core\Auth\Platform\Clock;
use App\Core\Auth\Platform\PlatformLogin;
use App\Core\Auth\Platform\Totp;
use App\Core\Auth\Secrets;
use App\Core\Tenancy\TenantContext;
use LogicException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\MemorySession;

/**
 * Login of the platform administrators, with mandatory 2FA (TOTP).
 */
class PlatformLoginTest extends DatabaseTestCase {

/**
 * Password of the test administrator.
 *
 * @var string
 */
    private const PASSWORD = 'administrador de teste longo';

/**
 * Fixed instant of the tests (a multiple of 30 s).
 *
 * @var int
 */
    private const INSTANT = 1796140800;

/**
 * First login: setting up 2FA is mandatory before any access; then recovery codes
 * and an authenticated session.
 *
 * @return void
 */
    public function testFirstLoginRequiresSettingUp2fa(): void {
        $platformAdmin = $this->_platformAdmin();
        $session = new MemorySession();
        $login = $this->_login(self::INSTANT);

        $this->assertSame(PlatformLogin::SETUP_2FA, $login->login(' Admin@Exemplo.pt', self::PASSWORD, '203.0.113.9', $session));
        $this->assertGreaterThanOrEqual(1, $session->renewals);
        $this->assertNull($login->authenticated($session), 'Without 2FA, there is no access.');
        $this->_assertNoGlobalAuthorization($session, $login);

        $setup = $login->startSetup($session);
        $this->assertStringStartsWith('otpauth://totp/', $setup['uri']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup['qr']);

        $this->assertNull($login->confirmSetup('000000', '203.0.113.9', $session));
        $code = (new Totp(new Clock(self::INSTANT)))->currentCode($setup['secret']);
        $recoveryCodes = $login->confirmSetup($code, '203.0.113.9', $session);

        $this->assertCount(10, $recoveryCodes);
        $this->assertNull($login->authenticated($session), 'Not before the controller opens the session.');
        $this->_openSessionAsTheController($session, $login, $platformAdmin);
        $this->assertNotNull($login->authenticated($session));
        $stored = TableRegistry::get('Auth.PlatformAdmins')->find()->first();
        $this->assertNotSame($setup['secret'], $stored->totp_secret, 'The secret is stored encrypted.');
        $this->assertSame($setup['secret'], Secrets::decrypt($stored->totp_secret));
        $this->assertStringNotContainsString($recoveryCodes[0], (string)$stored->recovery_codes, 'The recovery codes are stored hashed.');
    }

/**
 * Following logins: password and then a TOTP code; the same code is not accepted
 * twice; only then is there a GlobalAuthorization, audited as the administrator.
 *
 * @return void
 */
    public function testTotpCodeAndGlobalAuthorization(): void {
        $platformAdmin = $this->_platformAdmin(true);
        $code = (new Totp(new Clock(self::INSTANT)))->currentCode($this->_secret());

        $session = new MemorySession();
        $login = $this->_login(self::INSTANT);
        $this->assertSame(PlatformLogin::PENDING_2FA, $login->login('admin@exemplo.pt', self::PASSWORD, '203.0.113.9', $session));
        $this->_assertNoGlobalAuthorization($session, $login);
        $this->assertTrue($login->verifyCode($code, '203.0.113.9', $session));
        $this->_assertNoGlobalAuthorization($session, $login);
        $this->_openSessionAsTheController($session, $login, $platformAdmin);

        $authorization = GlobalAuthorization::forPlatformAdmin($session, $login);
        $this->assertSame(GlobalAuthorization::PLATFORM_ADMIN, $authorization->type);
        TenantContext::withoutScoping($authorization, 'Teste de administração', fn () => null);
        $this->assertSame((string)$platformAdmin->id, self::_connection()->fetchOne("SELECT actor_id FROM audit_log WHERE action = 'tenancy.without_scoping'"));

        // The same code, in another session, in the same step: refused.
        $otherSession = new MemorySession();
        $login->login('admin@exemplo.pt', self::PASSWORD, '203.0.113.9', $otherSession);
        $this->assertFalse($login->verifyCode($code, '203.0.113.9', $otherSession));
        // The code of the next step: accepted.
        $nextLogin = $this->_login(self::INSTANT + 30);
        $nextCode = (new Totp(new Clock(self::INSTANT + 30)))->currentCode($this->_secret());
        $this->assertTrue($nextLogin->verifyCode($nextCode, '203.0.113.9', $otherSession));
    }

/**
 * A recovery code works only once.
 *
 * @return void
 */
    public function testRecoveryCodeWorksOnce(): void {
        $this->_platformAdmin(true, ['abcd-ef01-2345']);
        $login = $this->_login(self::INSTANT);

        $session = new MemorySession();
        $login->login('admin@exemplo.pt', self::PASSWORD, '203.0.113.9', $session);
        $this->assertTrue($login->verifyCode(' ABCD-EF01-2345 ', '203.0.113.9', $session));

        $otherSession = new MemorySession();
        $login->login('admin@exemplo.pt', self::PASSWORD, '203.0.113.9', $otherSession);
        $this->assertFalse($login->verifyCode('abcd-ef01-2345', '203.0.113.9', $otherSession));
    }

/**
 * After 5 wrong codes, the step ends (back to the start), with audit.
 *
 * @return void
 */
    public function testTwoFactorAttemptsAreLimited(): void {
        $this->_platformAdmin(true);
        $login = $this->_login(self::INSTANT);
        $session = new MemorySession();
        $login->login('admin@exemplo.pt', self::PASSWORD, '203.0.113.9', $session);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->assertFalse($login->verifyCode('111111', '203.0.113.9', $session));
        }

        $this->assertNull($login->inStep($session, PlatformLogin::PENDING_2FA));
        $code = (new Totp(new Clock(self::INSTANT)))->currentCode($this->_secret());
        $this->assertFalse($login->verifyCode($code, '203.0.113.9', $session), 'After the limit, not even the right code works.');
        $this->assertSame(5, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action = 'auth.2fa_failed'"));
    }

/**
 * Wrong password: same answer as an email without an account, and audit only with the HMAC.
 *
 * @return void
 */
    public function testWrongPassword(): void {
        $this->_platformAdmin(true);
        $login = $this->_login(self::INSTANT);

        $this->assertNull($login->login('admin@exemplo.pt', 'errada errada errada', '203.0.113.9', new MemorySession()));
        $this->assertNull($login->login('ninguem@exemplo.pt', 'errada errada errada', '203.0.113.9', new MemorySession()));
        foreach (self::_connection()->fetchAllAssociative("SELECT * FROM audit_log WHERE action = 'auth.login_failed'") as $row) {
            $this->assertNull($row['tenant_id']);
            $this->assertStringNotContainsString('exemplo.pt', json_encode($row));
        }
    }

/**
 * A session with the Auth user and no second factor is not authenticated (and
 * gives no global authorization); the second-factor marker is only recorded right
 * after the second factor was passed, for the Auth user.
 *
 * @return void
 */
    public function testAuthUserWithoutSecondFactorIsNotAuthenticated(): void {
        $platformAdmin = $this->_platformAdmin(true);
        $login = $this->_login(self::INSTANT);

        // Only Auth::setUser(), no second factor.
        $session = new MemorySession();
        $session->write(PlatformLogin::SESSION_KEY, ['id' => (int)$platformAdmin->id, 'model' => 'PlatformAdmins']);
        $this->_assertNoGlobalAuthorization($session, $login);
        $this->assertNull($login->authenticated($session));
        $this->assertNull($session->read(PlatformLogin::SESSION_KEY), 'The platform data of the session is gone.');

        // Password accepted (pending step) and the Auth user: still no second factor.
        $session = new MemorySession();
        $login->login('admin@exemplo.pt', self::PASSWORD, '203.0.113.9', $session);
        $session->write(PlatformLogin::SESSION_KEY, ['id' => (int)$platformAdmin->id, 'model' => 'PlatformAdmins']);
        try {
            $login->recordSecondFactor($session, $platformAdmin);
            $this->fail('The marker is only recorded after the second factor.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('second factor', $exception->getMessage());
        }
        $this->assertNull($login->authenticated($session));

        // A marker of another administrator does not count.
        $session = new MemorySession();
        $session->write(PlatformLogin::SESSION_KEY, ['id' => (int)$platformAdmin->id, 'model' => 'PlatformAdmins']);
        $session->write(PlatformLogin::SECOND_FACTOR_KEY, (int)$platformAdmin->id + 1);
        $session->write(PlatformLogin::STARTED_KEY, time());
        $session->write(PlatformLogin::ACTIVITY_KEY, time());
        $this->assertNull($login->authenticated($session));
    }

/**
 * Opens the session as Platform\Auth does after the second factor:
 * Auth::setUser() (new id, the user under PlatformLogin::SESSION_KEY) and the
 * second-factor marker.
 *
 * @param \TestCase\MemorySession $session Session.
 * @param \App\Core\Auth\Platform\PlatformLogin $login Service.
 * @param \Nata\ORM\Entity $platformAdmin Platform administrator.
 * @return void
 */
    private function _openSessionAsTheController(MemorySession $session, PlatformLogin $login, Entity $platformAdmin): void {
        $session->renew();
        $session->write(PlatformLogin::SESSION_KEY, ['id' => (int)$platformAdmin->id, 'model' => 'PlatformAdmins']);
        $login->recordSecondFactor($session, $platformAdmin);
    }

/**
 * Confirms that the session does not yet give a global authorization.
 *
 * @param \TestCase\MemorySession $session Session.
 * @param \App\Core\Auth\Platform\PlatformLogin $login Service.
 * @return void
 */
    private function _assertNoGlobalAuthorization(MemorySession $session, PlatformLogin $login): void {
        try {
            GlobalAuthorization::forPlatformAdmin($session, $login);
            $this->fail('Without 2FA there can be no global authorization.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('2FA', $exception->getMessage());
        }
    }

/**
 * Creates the test administrator.
 *
 * @param bool $with2fa Whether 2FA is already set up.
 * @param array<int, string> $recoveryCodes Plain-text recovery codes.
 * @return \Nata\ORM\Entity
 */
    private function _platformAdmin(bool $with2fa = false, array $recoveryCodes = []): Entity {
        $data = [
            'email' => 'admin@exemplo.pt',
            'name' => 'Administrador de teste',
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'active' => 1,
        ];
        if ($with2fa) {
            $data['totp_secret'] = Secrets::encrypt($this->_secret());
            $data['totp_confirmed_at'] = '2026-11-01 00:00:00';
            $data['recovery_codes'] = array_map(fn ($code) => hash('sha256', $code), $recoveryCodes);
        }

        return TableRegistry::get('Auth.PlatformAdmins')->save($data);
    }

/**
 * Fixed TOTP secret of the tests.
 *
 * @return string
 */
    private function _secret(): string {
        return 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
    }

/**
 * Login service with a fixed clock.
 *
 * @param int $instant Timestamp.
 * @return \App\Core\Auth\Platform\PlatformLogin
 */
    private function _login(int $instant): PlatformLogin {
        return new PlatformLogin(new LoginThrottle(), new Totp(new Clock($instant)));
    }

}
