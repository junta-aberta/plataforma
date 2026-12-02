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
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Highlights through real requests: created with an image, shown on the home
 * page in their order, moved, hidden and deleted with the image.
 */
class HighlightsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'destaques.localhost';

/**
 * Field prefix of the form.
 *
 * @var string
 */
    private const FORM = 'highlight__main';

/**
 * A valid 1x1 PNG.
 *
 * @var string
 */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the highlights feature and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('destaques');
        $this->setFeatures($this->_tenant, ['highlights' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@destaques.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@destaques.example', 'password' => 'uma frase longa de teste']]);
    }

/**
 * Create, order, hide and delete.
 *
 * @return void
 */
    public function testHighlights(): void {
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-highlights"', $this->body());

        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Feira', '/agenda')]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escolha a imagem do destaque.', $this->body());
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Feira', '//outro.example/x')], $this->_image());
        $this->assertStringContainsString('Escreva uma página do site', $this->body());

        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Feira', '/agenda')], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Câmara', 'https://camara.example')], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-highlights"', $this->body());
        $this->assertLessThan(strpos($this->body(), 'Câmara'), strpos($this->body(), 'Feira'));
        $this->assertStringContainsString('href="https://camara.example" class="no-underline" rel="noopener noreferrer"', $this->body());

        // "Câmara" goes up: it is now first.
        $second = $this->_highlight('Câmara');
        $this->post(self::HOST, '/gestao/destaques/' . $second->id . '/subir');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/');
        $this->assertLessThan(strpos($this->body(), 'Feira'), strpos($this->body(), 'Câmara'));

        // Hidden, it leaves the home page; deleted, its image goes too.
        $first = $this->_highlight('Feira');
        $this->post(self::HOST, '/gestao/destaques/' . $first->id . '/editar', [self::FORM => ['published' => '0'] + $this->_fields('Feira', '/agenda')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('>Feira<', $this->body());
        $imagePath = FileStorage::publicDir() . (string)$first->image_path;
        $this->assertFileExists($imagePath);
        $this->post(self::HOST, '/gestao/destaques/' . $first->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist($imagePath);
    }

/**
 * Fields of the form.
 *
 * @param string $title Title.
 * @param string $link Link.
 * @return array<string, string>
 */
    private function _fields(string $title, string $link): array {
        return ['title' => $title, 'subtitle' => '', 'link_url' => $link, 'published' => '1'];
    }

/**
 * An image to send.
 *
 * @return array
 */
    private function _image(): array {
        return ['image' => [['name' => 'destaque.png', 'type' => 'image/png', 'content' => base64_decode(self::PNG)]]];
    }

/**
 * A highlight of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity
 */
    private function _highlight(string $title): Entity {
        $highlight = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Highlights.Highlights')->find()->where(['Highlights.title' => $title])->first());
        $this->assertNotNull($highlight, $title);

        return $highlight;
    }

}
