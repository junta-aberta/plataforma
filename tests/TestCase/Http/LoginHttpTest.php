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
use App\Core\Auth\PasswordSetup;
use App\Core\Auth\Roles;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Login of the tenants through real requests: CSRF, the Auth component (public and
 * protected actions), management, logout, the session (id renewal, binding to the
 * tenant, expiry, deactivated accounts), the single failure message, the attempt
 * limits, the forms of the Nata form builder with and without JavaScript, the
 * password link and the separation of the platform host.
 */
class LoginHttpTest extends HttpTestCase {

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'http-login.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Staff account of the test.
 *
 * @var \Nata\ORM\Entity
 */
    private Entity $_staff;

/**
 * Tenant with a staff member and a fregues.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('http-login', ['name' => 'Freguesia de Login Teste']);
        $this->_staff = $this->_account('funcionario@exemplo.pt', Roles::STAFF);
        $this->_account('fregues@exemplo.pt', Roles::FREGUES);
    }

/**
 * Login with CSRF, access to management, logout.
 *
 * @return void
 */
    public function testLoginManagementAndLogout(): void {
        $this->get(self::HOST, '/entrar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('autocomplete="current-password"', $this->body());
        $this->assertNotSame('', $this->csrfToken());

        // Without a CSRF token: 403 (with the tenant identity), no login.
        $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD), false);
        $this->assertSame(403, $this->statusCode());
        $this->assertStringContainsString('Freguesia de Login Teste', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringEndsWith('/entrar', (string)$this->location(), 'The POST without a token did not log in.');

        // Wrong password: a single message.
        $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', 'errada errada errada'));
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Não foi possível entrar.', $this->body());

        $this->post(self::HOST, '/entrar', $this->_loginData(' Funcionario@Exemplo.pt ', self::PASSWORD));
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/gestao', (string)$this->location());

        $this->get(self::HOST, '/gestao');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Conta funcionario@exemplo.pt', $this->body());
        $this->assertStringContainsString('· Funcionário', $this->body(), 'The role is shown by its pt-PT name, not its stored value.');

        $this->get(self::HOST, '/sair');
        $this->assertSame(405, $this->statusCode(), 'Logout only accepts POST.');

        $this->post(self::HOST, '/sair', $this->_logoutData());
        $this->assertSame(303, $this->statusCode());
        $this->assertSame(1, (int)self::_connection()->fetchOne("SELECT COUNT(*) FROM audit_log WHERE action = 'auth.logout' AND actor_id = ?", [(string)$this->_staff->id]));

        // Without a session, the Auth component sends the protected actions to the login.
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());
    }

/**
 * Public actions open without a session; the protected ones go to the login.
 *
 * @return void
 */
    public function testPublicAndProtectedActions(): void {
        $this->setFeatures($this->_tenant, ['news' => true]);

        foreach (['/', '/noticias', '/entrar', '/definir-palavra-passe/' . str_repeat('a', 43)] as $path) {
            $this->get(self::HOST, $path);
            $this->assertSame(200, $this->statusCode(), $path);
        }
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());
    }

/**
 * An authenticated fregues does not get into management (403).
 *
 * @return void
 */
    public function testFreguesDoesNotGetIntoManagement(): void {
        $this->_login('fregues@exemplo.pt');
        $this->assertStringEndsWith('/', (string)$this->location());

        $this->get(self::HOST, '/gestao');
        $this->assertSame(403, $this->statusCode());
        $this->assertStringContainsString('Acesso negado', $this->body());
    }

/**
 * The session id (the session cookie) changes on login and on logout; the
 * previous ids no longer authenticate.
 *
 * @return void
 */
    public function testSessionIdChangesOnLoginAndLogout(): void {
        // A visit to a protected page opens a session before the login.
        $this->get(self::HOST, '/gestao');
        $cookieBeforeLogin = $this->_cookies[self::SESSION_COOKIE] ?? null;
        $this->assertNotNull($cookieBeforeLogin, 'The session exists before the login.');

        $this->_login('funcionario@exemplo.pt');
        $cookieOfTheLogin = $this->_cookies[self::SESSION_COOKIE] ?? null;
        $this->assertNotNull($cookieOfTheLogin);
        $this->assertNotSame($cookieBeforeLogin, $cookieOfTheLogin, 'New session id on login.');
        $this->get(self::HOST, '/gestao');
        $this->assertSame(200, $this->statusCode());

        $this->_cookies[self::SESSION_COOKIE] = $cookieBeforeLogin;
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode(), 'The id from before the login does not authenticate.');

        $this->_cookies[self::SESSION_COOKIE] = $cookieOfTheLogin;
        $this->post(self::HOST, '/sair', $this->_logoutData());
        $this->assertSame(303, $this->statusCode());
        $this->assertNotSame($cookieOfTheLogin, $this->_cookies[self::SESSION_COOKIE] ?? null, 'New session id on logout.');

        $this->_cookies[self::SESSION_COOKIE] = $cookieOfTheLogin;
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode(), 'The id of the ended session does not authenticate.');
    }

/**
 * A session created in one tenant is destroyed when its cookie reaches another.
 *
 * @return void
 */
    public function testSessionOfOneTenantDoesNotAuthenticateInAnother(): void {
        $this->createTenant('http-outra');
        $this->_login('funcionario@exemplo.pt');
        $sessionCookie = $this->_cookies[self::SESSION_COOKIE];

        $this->get('http-outra.localhost', '/gestao');
        $this->assertSame(302, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());

        // Back on its own tenant, with the same cookie: the session was destroyed.
        $this->_cookies[self::SESSION_COOKIE] = $sessionCookie;
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode(), 'The session was destroyed.');
    }

/**
 * Every failure gives the same page with the same message: email without an
 * account, wrong password, account without a password, deactivated account.
 *
 * @return void
 */
    public function testEveryFailureGivesTheSameMessage(): void {
        $this->_account('sem.palavra@exemplo.pt', Roles::STAFF, null);
        $deactivated = $this->_account('inativa@exemplo.pt', Roles::STAFF);
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Auth.Users')->updateAll(['active' => 0], ['id' => $deactivated->id]));

        $this->get(self::HOST, '/entrar');
        $pages = [];
        foreach ([
            'no account' => ['nao.existe@exemplo.pt', self::PASSWORD],
            'wrong password' => ['funcionario@exemplo.pt', 'errada errada errada'],
            'no password' => ['sem.palavra@exemplo.pt', 'qualquer palavra-passe'],
            'deactivated' => ['inativa@exemplo.pt', self::PASSWORD],
        ] as $case => [$email, $password]) {
            $this->post(self::HOST, '/entrar', $this->_loginData($email, $password));
            $this->assertSame(200, $this->statusCode(), $case);
            $this->assertStringContainsString(LoginService::FAILURE_MESSAGE, $this->body(), $case);
            $pages[$case] = str_replace($email, '', $this->body());        }
        $this->assertCount(1, array_unique($pages), 'The pages differ only in the email typed.');
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode(), 'No failure logged in.');
    }

/**
 * The per-IP limit only counts failures: successful logins from one IP never block
 * it; 20 failures do, and another IP still logs in.
 *
 * @return void
 */
    public function testIpLimitOnlyCountsFailures(): void {
        $officeIp = ['X-Test-Remote-Addr' => '198.51.100.1'];
        $this->get(self::HOST, '/entrar');

        // More successful logins from one IP than its failure limit (20).
        for ($login = 0; $login < 22; $login++) {
            $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD), true, $officeIp);
            $this->assertSame(303, $this->statusCode(), 'Successful login ' . $login);
        }

        // 20 failures (4 per email, below the per-email limit) from that IP...
        for ($failure = 0; $failure < 20; $failure++) {
            $this->post(self::HOST, '/entrar', $this->_loginData('desconhecido' . ($failure % 5) . '@exemplo.pt', 'errada errada errada'), true, $officeIp);
            $this->assertSame(200, $this->statusCode());
        }
        // ...block that IP, even with the right password, but not another one.
        $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD), true, $officeIp);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString(LoginService::FAILURE_MESSAGE, $this->body());
        $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD), true, ['X-Test-Remote-Addr' => '198.51.100.2']);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * Headers sent by the client never change the IP that is counted (CONTORNO-NATAPHP-7):
 * 20 failures from one connection, each with a different Client-IP, ClientAddress,
 * X-Forwarded-For and CF-Connecting-IP, block that connection.
 *
 * @return void
 */
    public function testIpLimitIgnoresSpoofedHeaders(): void {
        $this->get(self::HOST, '/entrar');
        for ($failure = 0; $failure < 20; $failure++) {
            $spoofed = '203.0.113.' . ($failure + 1);
            $this->post(self::HOST, '/entrar', $this->_loginData('desconhecido' . ($failure % 5) . '@exemplo.pt', 'errada errada errada'), true, [
                'X-Test-Remote-Addr' => '198.51.100.9',
                'Client-IP' => $spoofed,
                'ClientAddress' => $spoofed,
                'X-Forwarded-For' => $spoofed,
                'CF-Connecting-IP' => $spoofed,
            ]);
            $this->assertSame(200, $this->statusCode());
        }

        $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD), true, [
            'X-Test-Remote-Addr' => '198.51.100.9',
            'Client-IP' => '203.0.113.200',
        ]);
        $this->assertSame(200, $this->statusCode(), 'The connection is blocked, whatever the headers say.');
        $this->assertStringContainsString(LoginService::FAILURE_MESSAGE, $this->body());
    }

/**
 * 5 failures on one email block it (even with the right password); another email
 * from the same IP still logs in.
 *
 * @return void
 */
    public function testEmailLimit(): void {
        $this->_account('colega@exemplo.pt', Roles::STAFF);
        $this->get(self::HOST, '/entrar');
        for ($failure = 0; $failure < 5; $failure++) {
            $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', 'tentativa ' . $failure . ' errada'));
        }

        $this->post(self::HOST, '/entrar', $this->_loginData('FUNCIONARIO@exemplo.pt', self::PASSWORD));
        $this->assertSame(200, $this->statusCode(), 'Blocked, even with the right password.');
        $this->post(self::HOST, '/entrar', $this->_loginData('colega@exemplo.pt', self::PASSWORD));
        $this->assertSame(303, $this->statusCode());
    }

/**
 * A session idle for too long, or older than the maximum duration, is logged out
 * (and stays logged out).
 *
 * @return void
 */
    public function testExpiredSessionsAreLoggedOut(): void {
        foreach (['Login.idleSeconds' => 2 * 3600, 'Login.maxDurationSeconds' => 12 * 3600] as $key => $normalValue) {
            $this->_login('funcionario@exemplo.pt');
            $this->get(self::HOST, '/gestao');
            $this->assertSame(200, $this->statusCode(), $key);

            $this->configureServer([$key => -1]);
            $this->get(self::HOST, '/gestao');
            $this->assertSame(302, $this->statusCode(), $key . ' expired.');
            $this->assertStringEndsWith('/entrar', (string)$this->location());

            $this->configureServer([$key => $normalValue]);
            $this->get(self::HOST, '/gestao');
            $this->assertSame(302, $this->statusCode(), $key . ': the session was logged out, not only refused.');
        }
    }

/**
 * A deactivated account loses its session on the next request (and stays out
 * after it is reactivated).
 *
 * @return void
 */
    public function testDeactivatedAccountIsLoggedOut(): void {
        $this->_login('funcionario@exemplo.pt');
        $this->get(self::HOST, '/gestao');
        $this->assertSame(200, $this->statusCode());

        $users = TableRegistry::get('Auth.Users');
        $this->withTenant($this->_tenant, fn () => $users->updateAll(['active' => 0], ['id' => $this->_staff->id]));
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode());

        $this->withTenant($this->_tenant, fn () => $users->updateAll(['active' => 1], ['id' => $this->_staff->id]));
        $this->get(self::HOST, '/gestao');
        $this->assertSame(302, $this->statusCode());
    }

/**
 * The login with JavaScript (nata.form.js): JSON with the CSRF token in a header.
 * A failure comes back as the form state with the single message in the form's
 * alert region (the typed password is never sent back); a success answers 201
 * with Nata-Location and opens the session. Without the token: 403.
 *
 * @return void
 */
    public function testAjaxLogin(): void {
        $this->get(self::HOST, '/entrar');

        $this->postAjax(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', 'errada errada errada'));
        $this->assertSame(200, $this->statusCode());
        $this->assertStringStartsWith('application/json', (string)$this->header('Content-Type'));
        $state = json_decode($this->body(), true);
        $this->assertFalse($state['form']['isValid']);
        $this->assertSame(LoginService::FAILURE_MESSAGE, $state['form']['error']);
        $this->assertNull($state['form']['elements']['auth__login-password']['value'], 'The password is never sent back.');
        $this->assertArrayNotHasKey('tenant', $state, 'Only the form, not the page variables.');

        $this->postAjax(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD), ['X-CSRF-Token' => 'errado']);
        $this->assertSame(403, $this->statusCode());

        $this->postAjax(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', self::PASSWORD));
        $this->assertSame(201, $this->statusCode());
        $this->assertStringEndsWith('/gestao', (string)$this->header('Nata-Location'));
        $this->get(self::HOST, '/gestao');
        $this->assertSame(200, $this->statusCode());
    }

/**
 * The login form of the theme 'junta': labels tied to the inputs, no required
 * marker, no placeholder as label, the error elements referenced by
 * aria-describedby, aria-invalid on an invalid field, the failure message in a
 * role="alert" region, the CSRF token kept after a refused submission.
 *
 * @return void
 */
    public function testLoginFormIsAccessible(): void {
        $this->get(self::HOST, '/entrar');
        $page = $this->body();
        foreach (['auth__login-email' => 'username', 'auth__login-password' => 'current-password'] as $inputId => $autocomplete) {
            $this->assertStringContainsString('<label for="' . $inputId . '" class="field-label">', $page);
            $this->assertMatchesRegularExpression('#<input [^>]*id="' . $inputId . '"[^>]*autocomplete="' . $autocomplete . '"[^>]*required[^>]*aria-describedby="' . $inputId . '-error"#', $page);
            $this->assertStringContainsString('id="' . $inputId . '-error"', $page);
        }
        // The Ágora marks only the optional fields: no asterisk, the required attribute is enough.
        $this->assertStringNotContainsString('field-required', $page);
        $this->assertStringNotContainsString('placeholder=', $page);
        $this->assertMatchesRegularExpression('#<div id="form-auth__login-error" class="nata-form-error form-error-box" role="alert" data-nata-form-error><span data-nata-form-error-message></span></div>#', $page, 'The alert region (the core box) is in the page before any message.');
        $this->assertStringContainsString('class="nata form-auth__login form-ajax"', $page, 'AJAX form of nata.form.js.');
        $this->assertStringContainsString('src="/nata/nata.form.min.js', $page);
        $this->assertStringContainsString('src="/i18n/pt.js', $page);

        // A field error (empty email): on its field, with aria-invalid.
        $this->post(self::HOST, '/entrar', $this->_loginData('', 'qualquer palavra-passe'));
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('#<input [^>]*id="auth__login-email"[^>]*aria-invalid="true"#', $this->body());
        $this->assertMatchesRegularExpression('#<p id="auth__login-email-error" class="[^"]*\bnata-field-error--visible\b[^"]*">\s*<span data-nata-form-error-message>[^<]+</span>#', $this->body());

        // The single failure message: in the alert region, shown, without marking a field.
        $this->post(self::HOST, '/entrar', $this->_loginData('funcionario@exemplo.pt', 'errada errada errada'));
        $this->assertStringStartsWith('text/html', (string)$this->header('Content-Type'));
        $this->assertMatchesRegularExpression('#<div id="form-auth__login-error" class="nata-form-error nata-form-error--visible form-error-box" role="alert" data-nata-form-error><span data-nata-form-error-message>' . preg_quote(LoginService::FAILURE_MESSAGE, '#') . '</span>#', $this->body());
        $this->assertStringNotContainsString('aria-invalid', $this->body());
        $this->assertStringNotContainsString('errada errada errada', $this->body(), 'The password is never shown again.');
        $this->assertMatchesRegularExpression('#name="_csrfToken" type="hidden" value="' . preg_quote($this->csrfToken(), '#') . '"#', $this->body(), 'The form shown again keeps the CSRF token.');
    }

/**
 * A POST to /sair without the "Sair" form: 400 (with the tenant identity), the
 * session stays.
 *
 * @return void
 */
    public function testLogoutNeedsTheButton(): void {
        $this->_login('funcionario@exemplo.pt');

        $this->post(self::HOST, '/sair');
        $this->assertSame(400, $this->statusCode());
        $this->assertStringContainsString('Freguesia de Login Teste', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertSame(200, $this->statusCode());
    }

/**
 * Setting the password through the link: the email as the hidden username, the
 * password policy and the confirmation on their fields, then the login page says
 * that it was set, the new password logs in and the link no longer works.
 *
 * @return void
 */
    public function testSetPasswordThroughTheLink(): void {
        $account = $this->_account('nova@exemplo.pt', Roles::FREGUES, null);
        $token = $this->withTenant($this->_tenant, fn () => PasswordSetup::createToken((int)$account->id, Actor::console(new ConsoleCommand())));
        $path = '/definir-palavra-passe/' . $token;

        $this->get(self::HOST, $path);
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('#<input [^>]*type="hidden" value="nova@exemplo.pt"[^>]*autocomplete="username"#', $this->body());
        $this->assertSame(2, substr_count($this->body(), 'autocomplete="new-password"'));

        $this->post(self::HOST, $path, $this->_setPasswordData('curta', 'curta'));
        $this->assertSame(200, $this->statusCode());
        $this->assertMatchesRegularExpression('#<input [^>]*id="auth__set_password-password"[^>]*aria-invalid="true"#', $this->body());
        $this->assertMatchesRegularExpression('#<p id="auth__set_password-password-error"[^>]*>\s*<span data-nata-form-error-message>[^<]*12 caracteres#', $this->body());

        $this->post(self::HOST, $path, $this->_setPasswordData('uma frase longa e minha', 'uma frase longa e tua'));
        $this->assertStringContainsString('As duas palavras-passe não coincidem.', $this->body());
        $this->assertMatchesRegularExpression('#<input [^>]*id="auth__set_password-password_confirmation"[^>]*aria-invalid="true"#', $this->body());

        $this->post(self::HOST, $path, $this->_setPasswordData('uma frase longa e minha', 'uma frase longa e minha'));
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());
        $this->get(self::HOST, '/entrar');
        $this->assertStringContainsString('A palavra-passe ficou definida.', $this->body());

        $this->post(self::HOST, '/entrar', $this->_loginData('nova@exemplo.pt', 'uma frase longa e minha'));
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, $path);
        $this->assertStringContainsString('Este link já não é válido.', $this->body());
    }

/**
 * Platform routes only on the platform host, at its root (the same paths
 * are the tenant's own pages on a tenant host); tenant routes never there;
 * the old addresses /plataforma/... redirect to the new ones.
 *
 * @return void
 */
    public function testPlatformHostIsSeparate(): void {
        $this->get(self::PLATFORM_HOST, '/entrar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Administração da plataforma', $this->body());
        $this->assertStringNotContainsString('Freguesia de Login Teste', $this->body());

        foreach (['/gestao', '/noticias', '/balcao', '/criar-conta'] as $path) {
            $this->get(self::PLATFORM_HOST, $path);
            $this->assertSame(404, $this->statusCode(), $path);
        }

        $this->get(self::HOST, '/entrar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Freguesia de Login Teste', $this->body(), 'The tenant\'s own login.');
        foreach (['/freguesias', '/auditoria', '/plataforma/entrar'] as $path) {
            $this->get(self::HOST, $path);
            $this->assertSame(404, $this->statusCode(), $path);
        }
        $this->assertStringContainsString('Freguesia de Login Teste', $this->body(), 'The 404 in the tenant shows its identity.');

        $this->get(self::PLATFORM_HOST, '/plataforma/entrar');
        $this->assertSame(301, $this->statusCode());
        $this->assertSame('/entrar', parse_url((string)$this->location(), PHP_URL_PATH));
        $this->get(self::PLATFORM_HOST, '/plataforma/freguesias?estado=ativas');
        $this->assertSame(301, $this->statusCode());
        $this->assertStringEndsWith('/freguesias?estado=ativas', (string)$this->location());
        $this->get(self::PLATFORM_HOST, '/plataforma');
        $this->assertSame(301, $this->statusCode());
        $this->assertSame('/', parse_url((string)$this->location(), PHP_URL_PATH));
    }

/**
 * Fields of the login form (Form/Auth/Login), as a plain POST sends them.
 *
 * @param string $email Email.
 * @param string $password Password.
 * @return array
 */
    private function _loginData(string $email, string $password): array {
        return ['auth__login' => ['email' => $email, 'password' => $password]];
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
 * Fields of the password form (Form/Auth/SetPassword), as a plain POST sends them.
 *
 * @param string $password New password.
 * @param string $confirmation Its confirmation.
 * @return array
 */
    private function _setPasswordData(string $password, string $confirmation): array {
        return ['auth__set_password' => ['password' => $password, 'password_confirmation' => $confirmation]];
    }

/**
 * Logs in through the login page (303 on success).
 *
 * @param string $email Email.
 * @return void
 */
    private function _login(string $email): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', $this->_loginData($email, self::PASSWORD));
        $this->assertSame(303, $this->statusCode(), 'Login of ' . $email);
    }

/**
 * Creates an account with a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @param string|null $password Password (null: without a password).
 * @return \Nata\ORM\Entity
 */
    private function _account(string $email, string $role, ?string $password = self::PASSWORD): Entity {
        return $this->withTenant($this->_tenant, function () use ($email, $role, $password) {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta ' . $email,
                'password_hash' => $password === null ? null : password_hash($password, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));

            return $account;
        });
    }

}
