<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Auth;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\DuplicateAccountException;
use App\Core\Auth\Email;
use App\Core\Auth\LoginService;
use App\Core\Auth\Roles;
use App\Core\Auth\Secrets;
use App\Core\Auth\UserSession;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\MemorySession;

/**
 * Tenant login (LoginService): normalised emails, accounts without a password,
 * brute force, not revealing accounts and audit; session expiry rules
 * (UserSession). The session itself is opened by the controller with the Auth
 * component: Http\LoginHttpTest covers the session id renewal, the tenant binding,
 * the expiry and the deactivated accounts through real requests.
 */
class LoginTest extends DatabaseTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'cavalo bateria agrafo correto';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('login');
    }

/**
 * The same email with different capitals or spaces is the same email.
 *
 * @return void
 */
    public function testEmailWithCapitalsAndSpacesIsTheSame(): void {
        $this->_createAccount('ana.silva@exemplo.pt');

        foreach (['ana.silva@exemplo.pt', '  Ana.Silva@Exemplo.PT ', 'ANA.SILVA@EXEMPLO.PT'] as $email) {
            $user = $this->_login($email, self::PASSWORD);
            $this->assertNotNull($user, $email);
        }

        $this->assertSame('ana.silva@exemplo.pt', Email::normalize(" \tAna.Silva@EXEMPLO.pt\n"));

        // Creating another account with the same email (written differently) is refused, and the existing account stays intact.
        $this->expectException(DuplicateAccountException::class);
        $this->_createAccount(' ANA.SILVA@exemplo.pt', 'outra palavra-passe longa');
    }

/**
 * An account without a password never logs in, with any password.
 *
 * @return void
 */
    public function testAccountWithoutPasswordNeverLogsIn(): void {
        $this->_createAccount('sem.palavra@exemplo.pt', null);

        foreach (['', ' ', 'qualquer coisa', LoginService::DUMMY_HASH] as $password) {
            $this->assertNull($this->_login('sem.palavra@exemplo.pt', $password), var_export($password, true));
        }
        $this->assertSame(['no_password'], array_unique(array_column($this->_failures(), 'reason')));
    }

/**
 * Failures do not reveal whether the email has an account: same result, same public
 * audit (only the HMAC of the email) and similar time.
 *
 * @return void
 */
    public function testFailuresDoNotRevealWhetherThereIsAnAccount(): void {
        $this->_createAccount('existe@exemplo.pt');

        $timeWithAccount = $this->_minimumTime(fn () => $this->assertNull($this->_login('existe@exemplo.pt', 'errada errada errada')));
        $timeWithoutAccount = $this->_minimumTime(fn () => $this->assertNull($this->_login('nao.existe@exemplo.pt', 'errada errada errada')));

        // Both verify a bcrypt hash: the times are of the same order.
        $ratio = $timeWithAccount / max($timeWithoutAccount, 0.000001);
        $this->assertGreaterThan(0.5, $ratio, sprintf('with account %.4fs, without account %.4fs', $timeWithAccount, $timeWithoutAccount));
        $this->assertLessThan(2.0, $ratio, sprintf('with account %.4fs, without account %.4fs', $timeWithAccount, $timeWithoutAccount));

        $rows = self::_connection()->fetchAllAssociative("SELECT * FROM audit_log WHERE action = 'auth.login_failed'");
        $this->assertCount(6, $rows);
        foreach ($rows as $row) {
            $this->assertStringNotContainsString('exemplo.pt', json_encode($row), 'No plain-text email in the audit_log.');
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', json_decode($row['details'], true)['email_hmac']);
            $this->assertSame('anonymous', $row['actor_type']);
            $this->assertSame('203.0.113.9', $row['ip']);
        }
        $this->assertSame(Secrets::hmac('existe@exemplo.pt'), json_decode($rows[0]['details'], true)['email_hmac']);
    }

/**
 * Successful login: the user, with last_login_at, audited. The service does not
 * touch the session.
 *
 * @return void
 */
    public function testLoginIsAudited(): void {
        $account = $this->_createAccount('funcionario@exemplo.pt');

        $user = $this->_login('funcionario@exemplo.pt', self::PASSWORD);

        $this->assertSame((int)$account->id, (int)$user->id);
        $this->assertNotNull(self::_connection()->fetchOne('SELECT last_login_at FROM users WHERE id = ?', [(int)$account->id]));
        $login = self::_connection()->fetchAssociative("SELECT * FROM audit_log WHERE action = 'auth.login'");
        $this->assertSame('user', $login['actor_type']);
        $this->assertSame((string)$account->id, $login['actor_id']);
        $this->assertSame((int)$this->_tenant->id, (int)$login['tenant_id']);
    }

/**
 * Logout: audited with the user (nothing is recorded without one).
 *
 * @return void
 */
    public function testLogoutIsAudited(): void {
        $account = $this->_createAccount('sai@exemplo.pt');
        $user = $this->_login('sai@exemplo.pt', self::PASSWORD);

        $this->withTenant($this->_tenant, fn () => (new LoginService())->logout($user, '203.0.113.9'));
        $this->withTenant($this->_tenant, fn () => (new LoginService())->logout(null, '203.0.113.9'));

        $this->assertSame([(string)$account->id], self::_connection()->fetchFirstColumn("SELECT actor_id FROM audit_log WHERE action = 'auth.logout'"));
    }

/**
 * 5 failures on the same email block that email (even with the right password);
 * another email on the same IP still logs in.
 *
 * @return void
 */
    public function testBruteForceOnAnEmailBlocksTheEmail(): void {
        $this->_createAccount('alvo@exemplo.pt');
        $this->_createAccount('colega@exemplo.pt');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->assertNull($this->_login('alvo@exemplo.pt', 'tentativa ' . $attempt . ' errada'));
        }

        $this->assertNull($this->_login(' ALVO@exemplo.pt', self::PASSWORD), 'Blocked, even with the right password.');
        $failures = $this->_failures();
        $this->assertSame('blocked', end($failures)['reason']);
        $this->assertNotNull($this->_login('colega@exemplo.pt', self::PASSWORD), 'Another email on the same IP logs in.');
    }

/**
 * The per-IP limit only counts failures: many people logging in successfully from
 * the same IP (the junta's network) are never blocked. Failures, however, do count.
 *
 * @return void
 */
    public function testIpLimitOnlyCountsFailures(): void {
        $emails = [];
        for ($index = 1; $index <= 6; $index++) {
            $emails[] = $this->_createAccount('pessoa' . $index . '@exemplo.pt')->email;
        }

        // 60 successful logins from the same IP (3x the limit of 20).
        for ($round = 0; $round < 10; $round++) {
            foreach ($emails as $email) {
                $this->assertNotNull($this->_login($email, self::PASSWORD, '198.51.100.1'), $email . ' in round ' . $round);
            }
        }

        // 20 failures (different emails, 4 per email, below the per-email limit) from that IP...
        for ($failure = 0; $failure < 20; $failure++) {
            $this->assertNull($this->_login('desconhecido' . ($failure % 5) . '@exemplo.pt', 'errada errada errada', '198.51.100.1'));
        }
        // ...block that IP, but not the others.
        $this->assertNull($this->_login($emails[0], self::PASSWORD, '198.51.100.1'));
        $this->assertNotNull($this->_login($emails[0], self::PASSWORD, '198.51.100.2'));
    }

/**
 * The credentials of one tenant do not work in another (accounts per tenant).
 *
 * @return void
 */
    public function testAccountFromAnotherTenantDoesNotLogIn(): void {
        $this->_createAccount('ana@exemplo.pt');
        $otherTenant = $this->createTenant('outra-login');

        $result = $this->withTenant($otherTenant, fn () => (new LoginService())->login('ana@exemplo.pt', self::PASSWORD, '203.0.113.9'));

        $this->assertNull($result);
    }

/**
 * The session expires after inactivity (Login.idleSeconds) and after the maximum
 * duration (Login.maxDurationSeconds); a session without the instants of start()
 * counts as expired.
 *
 * @return void
 */
    public function testSessionExpiry(): void {
        $session = new MemorySession();
        $this->assertTrue(UserSession::expired($session), 'Without start(), expired.');

        UserSession::start($session);
        $this->assertFalse(UserSession::expired($session));

        $session->write(UserSession::ACTIVITY_KEY, time() - 2 * 3600 + 5);
        $this->assertFalse(UserSession::expired($session));
        $session->write(UserSession::ACTIVITY_KEY, time() - 2 * 3600 - 1);
        $this->assertTrue(UserSession::expired($session), 'Idle for more than 2 hours.');

        UserSession::start($session);
        $session->write(UserSession::STARTED_KEY, time() - 12 * 3600 - 1);
        UserSession::touch($session);
        $this->assertTrue(UserSession::expired($session), 'Older than 12 hours, even if active.');

        UserSession::forget($session);
        $this->assertNull($session->read(UserSession::STARTED_KEY));
        $this->assertTrue(UserSession::expired($session));
    }

/**
 * Creates an account in the test tenant, with the staff role.
 *
 * @param string $email Email.
 * @param string|null $password Password (null: without a password).
 * @return \Nata\ORM\Entity
 */
    private function _createAccount(string $email, ?string $password = self::PASSWORD): Entity {
        return $this->withTenant($this->_tenant, function () use ($email, $password) {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta de teste',
                'password_hash' => $password === null ? null : password_hash($password, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));

            return $account;
        });
    }

/**
 * Tries to log in to the test tenant.
 *
 * @param string $email Email.
 * @param string $password Password.
 * @param string $ip IP.
 * @return \Nata\ORM\Entity|null
 */
    private function _login(string $email, string $password, string $ip = '203.0.113.9'): ?Entity {
        return $this->withTenant($this->_tenant, fn () => (new LoginService())->login($email, $password, $ip));
    }

/**
 * Details of the recorded login failures.
 *
 * @return array<int, array>
 */
    private function _failures(): array {
        $details = self::_connection()->fetchFirstColumn("SELECT details FROM audit_log WHERE action = 'auth.login_failed' ORDER BY id");

        return array_map(fn ($json) => json_decode($json, true), $details);
    }

/**
 * Shortest time of 3 runs.
 *
 * @param callable $operation Operation.
 * @return float Seconds.
 */
    private function _minimumTime(callable $operation): float {
        $times = [];
        for ($run = 0; $run < 3; $run++) {
            $start = hrtime(true);
            $operation();
            $times[] = (hrtime(true) - $start) / 1e9;
        }

        return min($times);
    }

}
