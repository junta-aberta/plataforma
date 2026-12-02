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
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Streets through real requests: imported from a list, listed and searched on
 * the site, suggested in the address of an issue only with the feature on.
 */
class StreetsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'ruas.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the streets and issues features and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('ruas');
        $this->setFeatures($this->_tenant, ['streets' => true, 'issues' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@ruas.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@ruas.example', 'password' => 'uma frase longa de teste']]);
    }

/**
 * Import, duplicates, public list and search, suggestions in the issues.
 *
 * @return void
 */
    public function testStreets(): void {
        $this->get(self::HOST, '/gestao/ruas/importar');
        $this->post(self::HOST, '/gestao/ruas/importar', ['street__import' => ['streets' => "Rua da Escola; 0000-001; Centro\nTravessa do Moinho; 12345"]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Linha 2: o código postal «12345» não tem o formato 0000-000.', $this->body());
        $this->assertSame(0, $this->_count());

        $this->post(self::HOST, '/gestao/ruas/importar', ['street__import' => ['streets' => "Rua da Escola; 0000-001; Centro\r\nTravessa do Moinho\t0000-002\nLargo da Feira\n\nRua da Escola; 0000-001"]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(3, $this->_count());
        $this->get(self::HOST, '/gestao/ruas');
        $this->assertStringContainsString('3 ruas importadas (1 já estava na lista).', $this->body());

        $this->post(self::HOST, '/gestao/ruas/nova', ['street__main' => ['name' => 'Rua da Escola', 'postal_code' => '0000-001', 'locality' => '']]);
        $this->assertStringContainsString('Esta rua já está na lista.', $this->body());
        $this->post(self::HOST, '/gestao/ruas/nova', ['street__main' => ['name' => 'Avenida Nova', 'postal_code' => '0000-1', 'locality' => '']]);
        $this->assertStringContainsString('formato 0000-000', $this->body());

        $this->get(self::HOST, '/ruas');
        $this->assertStringContainsString('Travessa do Moinho', $this->body());
        $this->assertStringContainsString('0000-002', $this->body());
        $this->assertStringContainsString('href="#ruas-R"', $this->body());
        $this->get(self::HOST, '/ruas?q=moinho');
        $this->assertStringContainsString('1 rua encontrada', $this->body());
        $this->assertStringNotContainsString('Rua da Escola', $this->body());

        $this->get(self::HOST, '/ocorrencias/nova');
        $this->assertStringContainsString('list="freguesia-streets"', $this->body());
        $this->assertStringContainsString('<option value="Rua da Escola, 0000-001">', $this->body());
        $this->setFeatures($this->_tenant, ['streets' => false]);
        $this->get(self::HOST, '/ocorrencias/nova');
        $this->assertStringNotContainsString('freguesia-streets', $this->body());
        $this->get(self::HOST, '/ruas');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Streets of the test tenant.
 *
 * @return int
 */
    private function _count(): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Streets.Streets')->find()->count());
    }

}
