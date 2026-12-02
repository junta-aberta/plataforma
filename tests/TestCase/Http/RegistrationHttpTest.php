<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Auth\Roles;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * "Criar conta ou recuperar o acesso" through real requests: a new email
 * becomes a fregues account that enters after the emailed link; an existing
 * account gets a recovery link; the page never says which.
 */
class RegistrationHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'registo.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant of the test.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('registo');
    }

/**
 * New account: fregues, no password until the link; then it logs in.
 *
 * @return void
 */
    public function testNewAccount(): void {
        $this->get(self::HOST, '/entrar');
        $this->assertStringContainsString('href="/criar-conta"', $this->body());
        $this->get(self::HOST, '/criar-conta');
        $this->assertSame(200, $this->statusCode());
        $this->post(self::HOST, '/criar-conta', ['auth__register' => ['name' => 'Ana Exemplo', 'email' => ' Ana@Exemplo.test ']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertStringEndsWith('/criar-conta/enviado', (string)$this->location());

        $user = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'ana@exemplo.test'])->first());
        $this->assertNotNull($user);
        $this->assertNull($user->password_hash);
        $this->assertSame([Roles::FREGUES], $this->withTenant($this->_tenant, fn () => Roles::forUser((int)$user->id)));
        $this->assertStringContainsString('Ative a sua conta', $this->sentEmails()[0]['subject']);

        $link = $this->linkInLastEmail('/definir-palavra-passe/');
        $this->get(self::HOST, $link);
        $this->post(self::HOST, $link, ['auth__set_password' => [
            'username' => 'ana@exemplo.test',
            'password' => 'uma frase longa de teste',
            'password_confirmation' => 'uma frase longa de teste',
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'ana@exemplo.test', 'password' => 'uma frase longa de teste']]);
        $this->assertSame(303, $this->statusCode());
        $this->assertStringEndsWith('/', (string)$this->location());
    }

/**
 * An existing account gets a recovery link (no second account); an inactive
 * one gets nothing; the answer is always the same page.
 *
 * @return void
 */
    public function testExistingAndInactiveAccounts(): void {
        $this->withTenant($this->_tenant, function () {
            $users = TableRegistry::get('Auth.Users');
            $users->save(['email' => 'rui@exemplo.test', 'name' => 'Rui', 'active' => 1]);
            $users->save(['email' => 'velho@exemplo.test', 'name' => 'Velho', 'active' => 0]);
        });

        $this->get(self::HOST, '/criar-conta');
        $this->post(self::HOST, '/criar-conta', ['auth__register' => ['name' => 'Outro nome', 'email' => 'rui@exemplo.test']]);
        $this->assertStringEndsWith('/criar-conta/enviado', (string)$this->location());
        $this->assertSame(1, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'rui@exemplo.test'])->count()));
        $this->assertStringContainsString('Recuperar o acesso', $this->sentEmails()[0]['subject']);
        $this->linkInLastEmail('/definir-palavra-passe/');

        $this->post(self::HOST, '/criar-conta', ['auth__register' => ['name' => 'Velho', 'email' => 'velho@exemplo.test']]);
        $this->assertStringEndsWith('/criar-conta/enviado', (string)$this->location());
        $this->assertCount(1, $this->sentEmails());
    }

}
