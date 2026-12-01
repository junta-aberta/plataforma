<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\LoginService;
use App\Core\Auth\Platform\Clock;
use App\Core\Auth\Platform\Totp;
use App\Core\Auth\Roles;
use App\Core\Auth\Secrets;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Login of the platform administrators through real requests: the Auth component
 * of the platform area, mandatory 2FA before any access, the session id renewal
 * and the separation from the tenant sessions.
 */
class PlatformLoginHttpTest extends HttpTestCase {

/**
 * Password of the test administrator.
 *
 * @var string
 */
    private const PASSWORD = 'administrador de teste longo';

/**
 * TOTP secret of the test administrator.
 *
 * @var string
 */
    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

/**
 * Password and TOTP code: no access before the code; the session id changes when
 * the session is opened and on logout.
 *
 * @return void
 */
    public function testPasswordThenCodeThenLogout(): void {
        $this->_platformAdmin(true);

        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(302, $this->statusCode(), 'Without a session, the Auth component sends to the login.');
        $this->assertStringEndsWith('/plataforma/entrar', (string)$this->location());

        $this->get(self::PLATFORM_HOST, '/plataforma/entrar');
        $this->post(self::PLATFORM_HOST, '/plataforma/entrar', $this->_loginData('admin@exemplo.pt', 'errada errada errada'));
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('#role="alert"[^>]*>\s*<span data-nata-form-error-message>' . preg_quote(LoginService::FAILURE_MESSAGE, '#') . '#', $this->body());
        $this->postAjax(self::PLATFORM_HOST, '/plataforma/entrar', $this->_loginData('ninguem@exemplo.pt', 'errada errada errada'));
        $this->assertSame(LoginService::FAILURE_MESSAGE, json_decode($this->body(), true)['form']['elements']['platform__login-form_error']['error']);

        $this->post(self::PLATFORM_HOST, '/plataforma/entrar', $this->_loginData(' Admin@Exemplo.pt', self::PASSWORD));
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/plataforma/verificar', (string)$this->location());

        // Password accepted, code still missing: no access.
        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/plataforma/entrar', (string)$this->location());

        $this->get(self::PLATFORM_HOST, '/plataforma/verificar');
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('#<input type="text" [^>]*id="platform__code-code"[^>]*inputmode="numeric"[^>]*autocomplete="one-time-code"#', $this->body());
        $this->post(self::PLATFORM_HOST, '/plataforma/verificar', $this->_codeData('000000'));
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('#<p id="platform__code-code-error"[^>]*>\s*<span data-nata-form-error-message>Código inválido\.</span>#', $this->body());
        $this->postAjax(self::PLATFORM_HOST, '/plataforma/verificar', $this->_codeData('111111'));
        $this->assertSame('Código inválido.', json_decode($this->body(), true)['form']['elements']['platform__code-code']['error']);

        $cookieBeforeTheCode = $this->_cookies[self::SESSION_COOKIE];
        $this->post(self::PLATFORM_HOST, '/plataforma/verificar', $this->_codeData($this->_currentCode(self::SECRET)));
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/plataforma', (string)$this->location());
        $this->assertNotSame($cookieBeforeTheCode, $this->_cookies[self::SESSION_COOKIE], 'New session id when the session is opened.');

        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Administrador de teste', $this->body());

        $cookieOfTheSession = $this->_cookies[self::SESSION_COOKIE];
        $this->post(self::PLATFORM_HOST, '/plataforma/sair', $this->_logoutData());
        $this->assertSame(303, $this->statusCode());
        $this->assertNotSame($cookieOfTheSession, $this->_cookies[self::SESSION_COOKIE] ?? null, 'New session id on logout.');
        $this->assertSame(1, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action = 'auth.logout' AND actor_type = 'platform_admin'"));

        $this->_cookies[self::SESSION_COOKIE] = $cookieOfTheSession;
        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(302, $this->statusCode(), 'The ended session does not authenticate.');
    }

/**
 * First login: setting up 2FA is mandatory; after it, recovery codes and access.
 *
 * @return void
 */
    public function testFirstLoginSetsUp2fa(): void {
        $this->_platformAdmin(false);

        $this->get(self::PLATFORM_HOST, '/plataforma/entrar');
        $this->post(self::PLATFORM_HOST, '/plataforma/entrar', $this->_loginData('admin@exemplo.pt', self::PASSWORD));
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/plataforma/configurar-2fa', (string)$this->location());

        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(302, $this->statusCode(), 'No access before the 2FA setup.');

        $this->get(self::PLATFORM_HOST, '/plataforma/configurar-2fa');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('class="nata form-platform__code form-default"', $this->body(), 'A plain POST (the recovery codes are shown on the page of the answer).');
        $this->assertMatchesRegularExpression('#Chave: <code[^>]*>([A-Z2-7]+)</code>#', $this->body());
        preg_match('#Chave: <code[^>]*>([A-Z2-7]+)</code>#', $this->body(), $match);

        $this->post(self::PLATFORM_HOST, '/plataforma/configurar-2fa', $this->_codeData($this->_currentCode($match[1])));
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Códigos de recuperação', $this->body());

        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(200, $this->statusCode());
    }

/**
 * A tenant session that reaches the platform host is destroyed (and does not
 * authenticate there); a platform session never authenticates on a tenant.
 *
 * @return void
 */
    public function testSessionsOfTheOtherAreaAreDestroyed(): void {
        $tenant = $this->createTenant('area-teste');
        $this->withTenant($tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'funcionario@exemplo.pt',
                'name' => 'Funcionário',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get('area-teste.localhost', '/entrar');
        $this->post('area-teste.localhost', '/entrar', ['auth__login' => ['email' => 'funcionario@exemplo.pt', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
        $tenantCookie = $this->_cookies[self::SESSION_COOKIE];

        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(302, $this->statusCode());

        $this->_cookies[self::SESSION_COOKIE] = $tenantCookie;
        $this->get('area-teste.localhost', '/gestao');
        $this->assertSame(302, $this->statusCode(), 'The tenant session was destroyed on the platform host.');

        // A platform session on a tenant host.
        $this->_platformAdmin(true);
        $this->_cookies = [];
        $this->get(self::PLATFORM_HOST, '/plataforma/entrar');
        $this->post(self::PLATFORM_HOST, '/plataforma/entrar', $this->_loginData('admin@exemplo.pt', self::PASSWORD));
        $this->post(self::PLATFORM_HOST, '/plataforma/verificar', $this->_codeData($this->_currentCode(self::SECRET)));
        $this->assertSame(303, $this->statusCode());
        $platformCookie = $this->_cookies[self::SESSION_COOKIE];

        $this->get('area-teste.localhost', '/gestao');
        $this->assertSame(302, $this->statusCode());
        $this->_cookies[self::SESSION_COOKIE] = $platformCookie;
        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(302, $this->statusCode(), 'The platform session was destroyed on the tenant host.');
    }

/**
 * Fields of the login form (Form/Platform/Login), as a plain POST sends them.
 *
 * @param string $email Email.
 * @param string $password Password.
 * @return array
 */
    private function _loginData(string $email, string $password): array {
        return ['platform__login' => ['email' => $email, 'password' => $password]];
    }

/**
 * Fields of the "Sair" button (Form/Auth/Logout).
 *
 * @return array
 */
    private function _logoutData(): array {
        return ['auth__logout' => ['confirm' => '1']];
    }

/**
 * Fields of the code form (Form/Platform/Code).
 *
 * @param string $code Code.
 * @return array
 */
    private function _codeData(string $code): array {
        return ['platform__code' => ['code' => $code]];
    }

/**
 * Current TOTP code of a secret.
 *
 * @param string $secret Base32 secret.
 * @return string
 */
    private function _currentCode(string $secret): string {
        return (new Totp(new Clock(time())))->currentCode($secret);
    }

/**
 * Creates the test administrator.
 *
 * @param bool $with2fa Whether 2FA is already set up.
 * @return \Nata\ORM\Entity
 */
    private function _platformAdmin(bool $with2fa): Entity {
        $data = [
            'email' => 'admin@exemplo.pt',
            'name' => 'Administrador de teste',
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'active' => 1,
        ];
        if ($with2fa) {
            $data['totp_secret'] = Secrets::encrypt(self::SECRET);
            $data['totp_confirmed_at'] = '2026-11-01 00:00:00';
            $data['recovery_codes'] = [];
        }

        return TableRegistry::get('Auth.PlatformAdmins')->save($data);
    }

}
