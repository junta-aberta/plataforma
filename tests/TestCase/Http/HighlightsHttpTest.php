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
use App\Core\Files\ResponsiveImages;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Highlights through real requests: with or without an image (described or
 * decorative), shown on the home page in their order, the one "em grande" only
 * when its image is good for it, moved, hidden and deleted with the image and
 * its copies.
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
 * Without an image, with one (described or decorative), the order, hidden
 * and deleted.
 *
 * @return void
 */
    public function testHighlights(): void {
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-highlights"', $this->body());

        // Without an image: accepted, its text takes the place.
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Feira', '/agenda')]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        // An image needs its description, unless it is decorative.
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Câmara', 'https://camara.example')], $this->_image());
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Descreva a imagem ou marque-a como decorativa.', $this->body());
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Câmara', '//outro.example/x', ['image_decorative' => '1'])], $this->_image());
        $this->assertStringContainsString('Escreva uma página do site', $this->body());
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Câmara', 'https://camara.example', ['image_decorative' => '1'])], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());

        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertStringContainsString('id="home-highlights"', $body);
        $this->assertLessThan(strpos($body, 'Câmara'), strpos($body, 'Feira'));
        $this->assertStringContainsString('<li class="highlight-item no-image">', $body);
        $this->assertStringContainsString('<li class="highlight-item has-image">', $body);
        $this->assertStringContainsString('href="https://camara.example" rel="noopener noreferrer"', $body);
        $this->assertStringNotContainsString('class="highlight-large"', $body, 'None marked: the grid.');

        // "Câmara" goes up: it is now first.
        $second = $this->_highlight('Câmara');
        $this->post(self::HOST, '/gestao/destaques/' . $second->id . '/subir');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/');
        $this->assertLessThan(strpos($this->body(), 'Feira'), strpos($this->body(), 'Câmara'));

        // Hidden, it leaves the home page; deleted, its image and copies go too.
        $this->post(self::HOST, '/gestao/destaques/' . $second->id . '/editar', [self::FORM => array_diff_key($this->_fields('Câmara', 'https://camara.example', ['image_decorative' => '1']), ['published' => true])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Câmara', $this->body());
        $imagePath = FileStorage::publicDir() . (string)$second->image_path;
        $this->assertFileExists($imagePath);
        $this->post(self::HOST, '/gestao/destaques/' . $second->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist($imagePath);
    }

/**
 * "Destacar em grande": only one at a time, and large only with an image big
 * enough (copies in several widths); a small one stays in the grid, with a
 * warning in the management.
 *
 * @return void
 */
    public function testLargeHighlight(): void {
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Obras na rua', '/noticias', ['featured' => '1', 'image_alt' => 'Passeio novo', 'image_focus' => '0-100'])], $this->_image(1500, 1000));
        $this->assertSame(303, $this->statusCode(), $this->body());
        $large = $this->_highlight('Obras na rua');
        $this->assertSame([1500, 1000, 0, 100], [(int)$large->image_width, (int)$large->image_height, (int)$large->image_focus_x, (int)$large->image_focus_y]);
        foreach ([320, 640, 960, 1280] as $width) {
            $this->assertFileExists(FileStorage::publicDir() . ResponsiveImages::variantPath((string)$large->image_path, $width));
        }
        $this->assertFileDoesNotExist(FileStorage::publicDir() . ResponsiveImages::variantPath((string)$large->image_path, 1920), 'Never larger than the original.');

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<article class="highlight-large">', $this->body());
        $this->assertMatchesRegularExpression('#<img src="/[^"]+-640w\.png" srcset="[^"]+ 1500w" sizes="\(min-width: 768px\) 600px, 100vw" width="1500" height="1000" alt="Passeio novo" class="highlight-large-image" style="object-position: 0% 100%"#', $this->body());

        // A small image marked "em grande": large, but only the text; a warning.
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Festa', '/agenda', ['featured' => '1', 'image_alt' => 'A festa'])], $this->_image(800, 450));
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame(0, (int)$this->_highlight('Obras na rua')->featured, 'Only one at a time.');
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('class="highlight-large"', $this->body());
        $this->assertStringContainsString('<article class="highlight-large-text-only">', $this->body());
        $this->assertStringNotContainsString('alt="A festa"', $this->body(), 'The small photo is not shown large.');
        $this->assertLessThan(strpos($this->body(), 'Obras na rua'), strpos($this->body(), 'Festa'), 'The large one first; the other in the grid.');
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertStringContainsString('a imagem não tem tamanho suficiente, aparece só o texto', $this->body());
        $this->get(self::HOST, '/gestao/destaques/' . $this->_highlight('Festa')->id . '/editar');
        $this->assertStringContainsString('A imagem tem 800 × 450 píxeis', $this->body());

        // An image without a description nor the mark "decorative" (sent
        // before descriptions were required): flagged in the management.
        $this->withTenant($this->_tenant, function () {
            $table = TableRegistry::get('Highlights.Highlights');
            $festa = $table->find()->where(['Highlights.title' => 'Festa'])->first();
            $festa->set('image_alt', null);
            $table->save($festa);
        });
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertSame(1, substr_count($this->body(), 'Descrição em falta'));

        // Deleted: the copies go with the image.
        $this->post(self::HOST, '/gestao/destaques/' . $large->id . '/apagar');
        $this->assertFileDoesNotExist(FileStorage::publicDir() . ResponsiveImages::variantPath((string)$large->image_path, 640));
    }

/**
 * Fields of the form.
 *
 * @param string $title Title.
 * @param string $link Link.
 * @param array<string, string> $extra Other fields.
 * @return array<string, string>
 */
    private function _fields(string $title, string $link, array $extra = []): array {
        return $extra + ['title' => $title, 'label' => '', 'subtitle' => 'Uma frase.', 'link_url' => $link, 'published' => '1', 'featured' => '0', 'image_alt' => '', 'image_decorative' => '0', 'image_focus' => '50-50'];
    }

/**
 * An image to send: a 1x1 PNG, or one of the given size.
 *
 * @param int|null $width Width.
 * @param int|null $height Height.
 * @return array
 */
    private function _image(?int $width = null, ?int $height = null): array {
        $content = base64_decode(self::PNG);
        if ($width !== null) {
            $image = imagecreatetruecolor($width, (int)$height);
            imagefilledrectangle($image, 0, 0, $width, (int)$height, imagecolorallocate($image, 30, 94, 77));
            ob_start();
            imagepng($image);
            $content = (string)ob_get_clean();
        }

        return ['image' => [['name' => 'destaque.png', 'type' => 'image/png', 'content' => $content]]];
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
