<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Auth\UserSession;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use TestCase\HttpRequests;
use TestCase\MemorySession;

/**
 * Login through the pages: CSRF, management, logout, sessions between tenants and
 * separation of the platform host.
 */
class LoginHttpTest extends DatabaseTestCase {

    use HttpRequests;

/**
 * Password of the test accounts.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with a staff member and a fregues; in-memory session.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('http-login', ['name' => 'Freguesia de Login Teste']);
        $this->_account('funcionario@exemplo.pt', Roles::STAFF);
        $this->_account('fregues@exemplo.pt', Roles::FREGUES);
        $this->_testSession = new MemorySession();
    }

/**
 * Login with CSRF, access to management, logout.
 *
 * @return void
 */
    public function testLoginManagementAndLogout(): void {
        $this->get('http-login.localhost', '/entrar');
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('autocomplete="current-password"', $this->body());
        $this->assertArrayHasKey('csrfToken', $this->_cookies);

        // Without a CSRF token: 403 (with the tenant identity), no login.
        $this->post('http-login.localhost', '/entrar', ['email' => 'funcionario@exemplo.pt', 'password' => self::PASSWORD], false);
        $this->assertSame(403, $this->_response->statusCode());
        $this->assertNull($this->_testSession->read(UserSession::ID_KEY));

        // Wrong password: a single message.
        $this->post('http-login.localhost', '/entrar', ['email' => 'funcionario@exemplo.pt', 'password' => 'errada errada errada']);
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('Não foi possível entrar.', $this->body());

        $this->post('http-login.localhost', '/entrar', ['email' => ' Funcionario@Exemplo.pt ', 'password' => self::PASSWORD]);
        $this->assertSame(303, $this->_response->statusCode());
        $this->assertStringEndsWith('/gestao', (string)$this->location());

        $this->get('http-login.localhost', '/gestao');
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('Conta funcionario@exemplo.pt', $this->body());
        $this->assertStringContainsString('· Funcionário', $this->body(), 'The role is shown by its pt-PT name, not its stored value.');

        $this->get('http-login.localhost', '/sair');
        $this->assertSame(405, $this->_response->statusCode(), 'Logout only accepts POST.');

        $this->post('http-login.localhost', '/sair');
        $this->assertSame(303, $this->_response->statusCode());
        $this->get('http-login.localhost', '/gestao');
        $this->assertSame(303, $this->_response->statusCode());
        $this->assertStringEndsWith('/entrar', (string)$this->location());
    }

/**
 * An authenticated fregues does not get into management (403).
 *
 * @return void
 */
    public function testFreguesDoesNotGetIntoManagement(): void {
        $this->get('http-login.localhost', '/entrar');
        $this->post('http-login.localhost', '/entrar', ['email' => 'fregues@exemplo.pt', 'password' => self::PASSWORD]);
        $this->assertSame(303, $this->_response->statusCode());

        $this->get('http-login.localhost', '/gestao');
        $this->assertSame(403, $this->_response->statusCode());
        $this->assertStringContainsString('Acesso negado', $this->body());
    }

/**
 * A session created in one tenant is destroyed when it reaches another (with the session cookie).
 *
 * @return void
 */
    public function testSessionOfOneTenantDoesNotAuthenticateInAnother(): void {
        $this->createTenant('http-outra');
        $this->get('http-login.localhost', '/entrar');
        $this->post('http-login.localhost', '/entrar', ['email' => 'funcionario@exemplo.pt', 'password' => self::PASSWORD]);
        $this->assertNotNull($this->_testSession->read(UserSession::ID_KEY));
        $this->_cookies['junta_aberta'] = 'session-id';

        $this->get('http-outra.localhost', '/gestao');

        $this->assertSame(303, $this->_response->statusCode());
        $this->assertNull($this->_testSession->read(UserSession::ID_KEY), 'The session was destroyed.');
    }

/**
 * Platform routes only on the platform host; tenant routes never there.
 *
 * @return void
 */
    public function testPlatformHostIsSeparate(): void {
        $this->get('admin.junta-aberta.test', '/plataforma/entrar');
        $this->assertSame(200, $this->_response->statusCode());
        $this->assertStringContainsString('Administração da plataforma', $this->body());
        $this->assertStringNotContainsString('Freguesia de Login Teste', $this->body());

        $this->get('admin.junta-aberta.test', '/');
        $this->assertSame(404, $this->_response->statusCode());
        $this->get('admin.junta-aberta.test', '/entrar');
        $this->assertSame(404, $this->_response->statusCode());

        $this->get('http-login.localhost', '/plataforma/entrar');
        $this->assertSame(404, $this->_response->statusCode());
        $this->assertStringContainsString('Freguesia de Login Teste', $this->body(), 'The 404 in the tenant shows its identity.');
    }

/**
 * Creates an account with a password and a role.
 *
 * @param string $email Email.
 * @param string $role Role.
 * @return void
 */
    private function _account(string $email, string $role): void {
        $this->withTenant($this->_tenant, function () use ($email, $role) {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => $email,
                'name' => 'Conta ' . $email,
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, $role, Actor::console(new ConsoleCommand()));
        });
    }

}
