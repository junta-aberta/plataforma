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
 * Directory through real requests: entries created in the management area,
 * listed by category, the useful ones on the home page, hidden ones nowhere.
 */
class DirectoryHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'diretorio.localhost';

/**
 * Field prefix of the form.
 *
 * @var string
 */
    private const FORM = 'directory_entry__main';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the directory feature and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('diretorio');
        $this->setFeatures($this->_tenant, ['directory' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@diretorio.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@diretorio.example', 'password' => 'uma frase longa de teste']]);
    }

/**
 * Create, list by category, home page, hidden entries.
 *
 * @return void
 */
    public function testDirectory(): void {
        $this->get(self::HOST, '/diretorio');
        $this->assertStringContainsString('Ainda não há contactos', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-directory"', $this->body());

        $this->get(self::HOST, '/gestao/diretorio/nova');
        $this->assertMatchesRegularExpression('/name="directory_entry__main\[published\]\[\]" type="checkbox" value="1" checked/', $this->body());

        // A web address must be http(s): never javascript: nor any other scheme.
        $this->post(self::HOST, '/gestao/diretorio/nova', [self::FORM => ['website' => 'ftp://farmacia.example'] + $this->_entry('Farmácia Central', 'pharmacy', '1', '1')]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('começado por https://', $this->body());
        $this->post(self::HOST, '/gestao/diretorio/nova', [self::FORM => ['website' => 'javascript:alert(1)'] + $this->_entry('Farmácia Central', 'pharmacy', '1', '1')]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('começado por https://', $this->body());
        $this->post(self::HOST, '/gestao/diretorio/nova', [self::FORM => ['website' => 'https://farmacia.example'] + $this->_entry('Farmácia Central', 'pharmacy', '1', '1')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('https://farmacia.example', $this->withTenant($this->_tenant, fn () => TableRegistry::get('Directory.DirectoryEntries')->find()->first())->website);
        $this->post(self::HOST, '/gestao/diretorio/nova', [self::FORM => $this->_entry('Escola do Largo', 'school', '0', '1')]);
        $this->post(self::HOST, '/gestao/diretorio/nova', [self::FORM => $this->_entry('Clube antigo', 'association', '0', '0')]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/diretorio');
        $this->assertStringContainsString('Farmácia Central', $this->body());
        $this->assertStringContainsString('Escola do Largo', $this->body());
        $this->assertStringContainsString('href="tel:200000010"', $this->body());
        $this->assertStringNotContainsString('Clube antigo', $this->body());
        $this->get(self::HOST, '/diretorio?categoria=school');
        $this->assertStringContainsString('Escola do Largo', $this->body());
        $this->assertStringNotContainsString('Farmácia Central', $this->body());

        // On the home page, a link in «Encontre também».
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<a href="/diretorio" class="home-link">', $this->body());
        $this->assertStringNotContainsString('Escola do Largo', $this->body());
    }

/**
 * Fields of an entry.
 *
 * @param string $name Name.
 * @param string $category Category.
 * @param string $onHome '1' to show it on the home page.
 * @param string $published '1' to show it on the site.
 * @return array<string, string> An unchecked checkbox is left out, as a browser does.
 */
    private function _entry(string $name, string $category, string $onHome, string $published): array {
        $fields = [
            'category' => $category,
            'name' => $name,
            'description' => '',
            'address' => 'Rua de Teste, 1',
            'phone' => '200 000 010',
            'email' => '',
            'website' => '',
            'opening_hours' => '',
            'position' => '1',
        ];

        return $fields + array_filter(['on_home' => $onHome, 'published' => $published], fn ($value) => $value === '1');
    }

}
