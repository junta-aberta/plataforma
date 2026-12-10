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
use App\Core\Files\Photos;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The photo gallery: an album made in the management (a draft until
 * published) with its photos (the photos field of the contents: described,
 * with a cover, removed and deleted with their files); the public list and
 * the album, the latest album on the home page and the search.
 */
class GalleryHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'galeria.localhost';

/**
 * Name of the album's form in a request.
 *
 * @var string
 */
    private const FORM = 'gallery_album__main';

/**
 * The photos field sent without JavaScript (the <noscript> of the widget).
 *
 * @var array
 */
    private const WITHOUT_JS = ['_photos_without_js' => ['photos' => '1']];

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the gallery and a staff account, logged in.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('galeria');
        $this->setFeatures($this->_tenant, ['gallery' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@galeria.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash('uma frase longa de teste', PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * The life of an album, from the management to the public pages (the photos
 * as a form sent without JavaScript: the photos field of every content).
 *
 * @return void
 */
    public function testAlbum(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/galeria/novo');
        $this->postMultipart(self::HOST, '/gestao/galeria/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('0')], ['photos' => [$this->_png('a'), $this->_png('b'), $this->_png('c')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $album = $this->_album('Festa de São João');
        $this->assertSame('festa-de-sao-joao', (string)$album->slug);
        $photos = $this->_photos($album);
        $this->assertCount(3, $photos);
        foreach ($photos as $photo) {
            $this->assertFileExists(FileStorage::publicDir() . (string)$photo->path);
        }

        // A draft is not public.
        $this->get(self::HOST, '/galeria/festa-de-sao-joao');
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/galeria');
        $this->assertStringContainsString('Ainda não há álbuns.', $this->body());

        // The list of the management says that photos are not described.
        $this->get(self::HOST, '/gestao/galeria');
        $this->assertStringContainsString('Fotografia sem descrição', $this->body());

        // The descriptions and the cover, then published.
        $this->get(self::HOST, '/gestao/galeria/' . $album->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/galeria/' . $album->id . '/editar', self::WITHOUT_JS + [
            '_photos_description' => ['photos' => [(string)$photos[0]->id => 'O rancho a dançar', (string)$photos[2]->id => 'A sardinhada']],
            '_photos_cover' => ['photos' => (string)$photos[1]->id],
            self::FORM => $this->_fields('1'),
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $photos = $this->_photos($album);
        $this->assertSame('O rancho a dançar', (string)$photos[0]->description);
        $this->assertSame([0, 1, 0], array_map(fn (Entity $photo): int => (int)$photo->featured, $photos));

        // The list with the cover; the album with all its photos, in order.
        $this->get(self::HOST, '/galeria');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('href="/galeria/festa-de-sao-joao"', $this->body());
        $this->assertStringContainsString('3 fotografias', $this->body());
        $this->assertStringContainsString(pathinfo((string)$photos[1]->path, PATHINFO_FILENAME), $this->body());

        $this->get(self::HOST, '/galeria/festa-de-sao-joao');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('<p>O arraial no largo.</p>', $body);
        $this->assertStringContainsString('<meta property="og:image" content="https://' . self::HOST . '/' . $photos[1]->path . '">', $body);
        $this->assertStringContainsString('data-caption="O rancho a dançar"', $body);
        $this->assertStringContainsString('data-caption="Fotografia 2 de Festa de São João"', $body);
        $this->assertSame(3, substr_count($body, 'data-gallery-item'));
        $this->assertLessThan(strpos($body, (string)$photos[2]->path), strpos($body, (string)$photos[0]->path));

        // The home page and the search.
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('id="home-gallery"', $this->body());
        $this->assertStringContainsString('<span class="sr-only">A sardinhada</span>', $this->body());
        $this->get(self::HOST, '/pesquisa?q=arraial');
        $this->assertStringContainsString('Festa de São João', $this->body());

        // A photo removed with its file.
        $removedPath = FileStorage::publicDir() . (string)$photos[0]->path;
        $this->postMultipart(self::HOST, '/gestao/galeria/' . $album->id . '/editar', self::WITHOUT_JS + ['_photos_remove' => ['photos' => [(string)$photos[0]->id]], self::FORM => $this->_fields('1')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertCount(2, $this->_photos($album));
        $this->assertFileDoesNotExist($removedPath);

        // The album deleted with all its photos.
        $paths = array_map(fn (Entity $photo): string => FileStorage::publicDir() . (string)$photo->path, $this->_photos($album));
        $this->get(self::HOST, '/gestao/galeria/' . $album->id . '/apagar');
        $this->assertStringContainsString('e as suas 2 fotografias', $this->body());
        $this->post(self::HOST, '/gestao/galeria/' . $album->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertNull($this->_album('Festa de São João'));
        $this->assertSame([], $this->_photos($album));
        foreach ($paths as $path) {
            $this->assertFileDoesNotExist($path);
        }
        $this->get(self::HOST, '/galeria/festa-de-sao-joao');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Only images are accepted.
 *
 * @return void
 */
    public function testRefusesOtherFiles(): void {
        $this->_login();
        $this->get(self::HOST, '/gestao/galeria/novo');
        $this->postMultipart(self::HOST, '/gestao/galeria/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('1')], ['photos' => [['name' => 'nota.txt', 'type' => 'text/plain', 'content' => 'texto']]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertNull($this->_album('Festa de São João'));
    }

/**
 * Without the feature, the gallery does not exist.
 *
 * @return void
 */
    public function testFeatureOff(): void {
        $this->setFeatures($this->_tenant, ['gallery' => false]);
        $this->get(self::HOST, '/galeria');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Logs in the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@galeria.example', 'password' => 'uma frase longa de teste']]);
    }

/**
 * A small PNG of its own content (a different colour per name).
 *
 * @param string $name Name.
 * @return array{name: string, type: string, content: string}
 */
    private function _png(string $name): array {
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, (int)imagecolorallocate($image, ord($name) % 256, 90, 60));
        ob_start();
        imagepng($image);

        return ['name' => $name . '.png', 'type' => 'image/png', 'content' => (string)ob_get_clean()];
    }

/**
 * An album of the test tenant by title.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity|null
 */
    private function _album(string $title): ?Entity {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Gallery.GalleryAlbums')->find()->where(['GalleryAlbums.title' => $title])->first());
    }

/**
 * The fields of the album's form.
 *
 * @param string $published '1' published, '0' a draft.
 * @return array
 */
    private function _fields(string $published): array {
        return ['title' => 'Festa de São João', 'taken_on' => '2026-06-24', 'description' => 'O arraial no largo.', 'published' => $published, 'image_focus' => '50-50'];
    }

/**
 * The photos of an album, in order.
 *
 * @param \Nata\ORM\Entity $album Album.
 * @return array<int, \Nata\ORM\Entity>
 */
    private function _photos(Entity $album): array {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->find()
            ->where(['Files.attached_to_model' => 'Gallery.GalleryAlbums', 'Files.attached_to_id' => (int)$album->id, 'Files.attached_to_association' => Photos::ASSOCIATION])
            ->order(['Files.position' => 'ASC', 'Files.id' => 'ASC'])
            ->toArray());
    }
}
