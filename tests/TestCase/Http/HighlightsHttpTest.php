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
use App\Core\Files\ResponsiveImages;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Highlights through real requests: with or without a photo (with JavaScript
 * or without), shown on the home page in their order, the one "em grande" only
 * when its photo is good for it, moved, hidden and deleted with the photo and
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
 * What the <noscript> of the photos field posts (a form sent without JavaScript).
 *
 * @var array
 */
    private const WITHOUT_JS = ['_photos_without_js' => ['photos' => '1']];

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
 * and deleted. The home page shows the first one in the «Destaque», with
 * «Mais destaques (N)» to /destaques, which has them all.
 *
 * @return void
 */
    public function testHighlights(): void {
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-featured"', $this->body());
        $this->get(self::HOST, '/destaques');
        $this->assertStringContainsString('De momento não há destaques.', $this->body());

        // Without a photo: accepted, its text takes the place.
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('Feira', '/agenda')]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        // With a photo (without JavaScript); the link is checked.
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('Câmara', '//outro.example/x')], $this->_image());
        $this->assertStringContainsString('Escreva uma página do site', $this->body());
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('Câmara', 'https://camara.example')], $this->_image());
        $this->assertSame(303, $this->statusCode(), $this->body());

        // One at a time on the home page: the first in the order.
        $this->get(self::HOST, '/');
        $body = $this->body();
        $this->assertMatchesRegularExpression('#<h3 id="home-featured" class="home-featured-title"><a href="/agenda">Feira</a></h3>#', $body);
        $this->assertStringNotContainsString('Câmara', $body);
        $this->assertStringContainsString('<a class="link-standalone" href="/destaques">Mais destaques (2) <span aria-hidden="true">→</span></a>', $body);
        $this->assertStringContainsString('Em destaque', $body, 'Without the news, the head of the block.');
        $this->get(self::HOST, '/destaques');
        $body = $this->body();
        $this->assertLessThan(strpos($body, 'Câmara'), strpos($body, 'Feira'));
        $this->assertStringContainsString('<li class="highlight-list-item">', $body);
        $this->assertStringContainsString('<li class="highlight-list-item has-image">', $body);
        $this->assertStringContainsString('href="https://camara.example" rel="noopener noreferrer"', $body);

        // "Câmara" goes up: it is now first.
        $second = $this->_highlight('Câmara');
        $this->post(self::HOST, '/gestao/destaques/' . $second->id . '/subir');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('href="https://camara.example" rel="noopener noreferrer">Câmara</a>', $this->body());
        $this->assertStringNotContainsString('Feira', $this->body());

        // Only one photo: another one needs "Retirar" on the current one.
        $this->get(self::HOST, '/gestao/destaques/' . $second->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/destaques/' . $second->id . '/editar', self::WITHOUT_JS + [self::FORM => $this->_fields('Câmara', 'https://camara.example')], $this->_image());
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Pode ter só uma fotografia', $this->body());

        // Hidden, it leaves the home page; deleted, its photo and copies go too.
        $this->postMultipart(self::HOST, '/gestao/destaques/' . $second->id . '/editar', self::WITHOUT_JS + [self::FORM => array_diff_key($this->_fields('Câmara', 'https://camara.example'), ['published' => true])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('Câmara', $this->body());
        $this->assertStringContainsString('>Feira</a>', $this->body());
        $this->assertStringNotContainsString('Mais destaques', $this->body(), 'Only one left.');
        $imagePath = FileStorage::publicDir() . (string)$this->_photo($second)->path;
        $this->assertFileExists($imagePath);
        $this->post(self::HOST, '/gestao/destaques/' . $second->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist($imagePath);
    }

/**
 * The photo of the «Destaque» only when it is large enough (copies in several
 * widths); with a small one, only the text, and a warning in the management.
 *
 * @return void
 */
    public function testFeaturedPhoto(): void {
        $this->get(self::HOST, '/gestao/destaques/novo');
        // With the uploader (JavaScript): the photo with its description.
        $posted = $this->uploadToField(self::HOST, self::FORM . '-photos', $this->_image(1500, 1000)['photos'][0]);
        $this->post(self::HOST, '/gestao/destaques/novo', [self::FORM => $this->_fields('Obras na rua', '/noticias', ['image_focus' => '0-100', 'photos' => [$posted + ['description' => 'Passeio novo']]])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $large = $this->_highlight('Obras na rua');
        $photo = $this->_photo($large);
        $metadata = is_string($photo->metadata) ? json_decode($photo->metadata, true) : (array)$photo->metadata;
        $this->assertSame([1500, 1000, 0, 100, 'Passeio novo'], [(int)$photo->width, (int)$photo->height, (int)$metadata['focus_x'], (int)$metadata['focus_y'], $photo->description]);
        foreach ([320, 640, 960, 1280] as $width) {
            $this->assertFileExists(FileStorage::publicDir() . ResponsiveImages::variantPath((string)$photo->path, $width));
        }
        $this->assertFileDoesNotExist(FileStorage::publicDir() . ResponsiveImages::variantPath((string)$photo->path, 1920), 'Never larger than the original.');

        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<article aria-labelledby="home-featured" class="home-featured has-image">', $this->body());
        $this->assertMatchesRegularExpression('#<img src="/[^"]+-640w\.png" srcset="[^"]+ 1500w" sizes="\(min-width: 1280px\) 560px, \(min-width: 768px\) 50vw, 100vw" width="1500" height="1000" alt="" class="home-featured-image" style="object-position: 0% 100%"#', $this->body());

        // A small photo, first: only the text; a warning.
        $this->get(self::HOST, '/gestao/destaques/novo');
        $this->postMultipart(self::HOST, '/gestao/destaques/novo', self::WITHOUT_JS + [self::FORM => $this->_fields('Festa', '/agenda')], $this->_image(800, 450));
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/gestao/destaques/' . $this->_highlight('Festa')->id . '/subir');
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<article aria-labelledby="home-featured" class="home-featured">', $this->body());
        $this->assertStringContainsString('>Festa</a>', $this->body());
        $this->assertStringNotContainsString('home-featured-image', $this->body(), 'The small photo is not shown.');
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertStringContainsString('A fotografia não tem tamanho suficiente para o lugar «Destaque»: aparece só o texto.', $this->body());
        $this->get(self::HOST, '/gestao/destaques/' . $this->_highlight('Festa')->id . '/editar');
        $this->assertStringContainsString('A imagem tem 800 × 450 píxeis', $this->body());

        // A photo without a description: flagged in the management; written
        // without JavaScript, in the list of the photos.
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertSame(1, substr_count($this->body(), 'Descrição em falta'));
        $festa = $this->_highlight('Festa');
        $this->get(self::HOST, '/gestao/destaques/' . $festa->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/destaques/' . $festa->id . '/editar', self::WITHOUT_JS + ['_photos_description' => ['photos' => [(string)$this->_photo($festa)->id => 'A festa']], self::FORM => $this->_fields('Festa', '/agenda')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertSame('A festa', $this->_photo($festa)->description);
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertSame(0, substr_count($this->body(), 'Descrição em falta'));

        // Deleted: the copies go with the photo.
        $this->post(self::HOST, '/gestao/destaques/' . $large->id . '/apagar');
        $this->assertFileDoesNotExist(FileStorage::publicDir() . ResponsiveImages::variantPath((string)$photo->path, 640));
    }

/**
 * The optional end: past, the highlight is off the site and ended in the
 * management (not deleted); future, on the site until then; none, on the site
 * until someone hides or ends it.
 *
 * @return void
 */
    public function testEnd(): void {
        $lisbon = new DateTimeZone('Europe/Lisbon');
        $past = (new DateTimeImmutable('-1 hour', $lisbon))->format('Y-m-d\TH:i');
        $future = (new DateTimeImmutable('+3 days', $lisbon))->setTime(18, 0)->format('Y-m-d\TH:i');
        foreach (['Campanha acabada' => $past, 'Campanha a decorrer' => $future, 'Sem fim' => ''] as $title => $end) {
            $this->get(self::HOST, '/gestao/destaques/novo');
            $this->postMultipart(self::HOST, '/gestao/destaques/novo', self::WITHOUT_JS + [self::FORM => $this->_fields($title, '/agenda', ['ends_at' => $end])]);
            $this->assertSame(303, $this->statusCode(), $this->body());
        }

        $this->get(self::HOST, '/destaques');
        $this->assertStringNotContainsString('Campanha acabada', $this->body(), 'Past end: off the site.');
        $this->assertStringContainsString('Campanha a decorrer', $this->body(), 'Future end: on the site.');
        $this->assertStringContainsString('Sem fim', $this->body(), 'No end: on the site.');

        $this->get(self::HOST, '/gestao/destaques');
        $body = $this->body();
        $this->assertMatchesRegularExpression('#Campanha acabada</a>.*?<span class="status-badge">Terminado</span>#s', $body, 'Kept in the management as ended.');
        $this->assertSame(1, substr_count($body, '>Terminado</span>'));
        $this->assertStringContainsString('No site até', $body);
        $this->assertNull($this->_highlight('Sem fim')->ends_at);

        // The end passes: it leaves by itself.
        $running = $this->_highlight('Campanha a decorrer');
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Highlights.Highlights')->updateAll(['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)], ['id' => $running->id]));
        $this->get(self::HOST, '/destaques');
        $this->assertStringNotContainsString('Campanha a decorrer', $this->body());

        // An ended one given a later end is back, and its review starts anew.
        $ended = $this->_highlight('Campanha acabada');
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Highlights.Highlights')->updateAll(['published_at' => gmdate('Y-m-d H:i:s', strtotime('-60 days'))], ['id' => $ended->id]));
        $this->get(self::HOST, '/gestao/destaques/' . $ended->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/destaques/' . $ended->id . '/editar', self::WITHOUT_JS + [self::FORM => $this->_fields('Campanha acabada', '/agenda', ['ends_at' => ''])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/destaques');
        $this->assertStringContainsString('Campanha acabada', $this->body());
        $this->assertGreaterThan(time() - 3600, strtotime((string)$this->_highlight('Campanha acabada')->published_at . ' UTC'));
    }

/**
 * The review of the highlights published for more than 30 days without an
 * end: not before, then in the list and in the panel; "Manter" silences it for
 * 30 days and it comes back; "Terminar" takes it off the site, kept as ended.
 *
 * @return void
 */
    public function testReviewAfterThirtyDays(): void {
        foreach (['Velho sem fim', 'Velho com fim', 'Recente'] as $title) {
            $this->get(self::HOST, '/gestao/destaques/novo');
            $end = $title === 'Velho com fim' ? (new DateTimeImmutable('+10 days', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d\TH:i') : '';
            $this->postMultipart(self::HOST, '/gestao/destaques/novo', self::WITHOUT_JS + [self::FORM => $this->_fields($title, '/agenda', ['ends_at' => $end])]);
            $this->assertSame(303, $this->statusCode(), $this->body());
        }
        $this->assertNotNull($this->_highlight('Recente')->published_at, 'Published now.');

        // 29 days: nothing yet.
        $this->_publishedDaysAgo(['Velho sem fim', 'Velho com fim'], 29);
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertStringNotContainsString('Terminar agora', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('Destaque há mais de 30 dias', $this->body());

        // 31 days: only the one without an end.
        $this->_publishedDaysAgo(['Velho sem fim', 'Velho com fim'], 31);
        $old = $this->_highlight('Velho sem fim');
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertSame(1, substr_count($this->body(), 'Terminar agora'));
        $this->assertMatchesRegularExpression('#id="destaque-' . $old->id . '".*?No site há mais de 30 dias, sem data de fim#s', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('Destaque há mais de 30 dias, sem data de fim', $this->body());
        $this->assertStringContainsString('href="/gestao/destaques#destaque-' . $old->id . '"', $this->body());

        // Only by POST.
        $this->get(self::HOST, '/gestao/destaques/' . $old->id . '/manter');
        $this->assertSame(405, $this->statusCode());

        // "Manter": silenced, still on the site.
        $this->post(self::HOST, '/gestao/destaques/' . $old->id . '/manter');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertStringContainsString('continua no site', $this->body());
        $this->assertStringNotContainsString('Terminar agora', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('Destaque há mais de 30 dias', $this->body());
        $this->get(self::HOST, '/destaques');
        $this->assertStringContainsString('Velho sem fim', $this->body());

        // 30 days after "Manter", it comes back.
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Highlights.Highlights')->updateAll(['kept_at' => gmdate('Y-m-d H:i:s', strtotime('-31 days'))], ['id' => $old->id]));
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('Destaque há mais de 30 dias, sem data de fim', $this->body());

        // "Terminar": off the site, ended in the management, no more review.
        $this->post(self::HOST, '/gestao/destaques/' . $old->id . '/terminar');
        $this->assertSame(303, $this->statusCode());
        $this->get(self::HOST, '/destaques');
        $this->assertStringNotContainsString('Velho sem fim', $this->body());
        $this->assertStringContainsString('Recente', $this->body());
        $this->get(self::HOST, '/gestao/destaques');
        $this->assertStringContainsString('terminou e saiu do site', $this->body());
        $this->assertMatchesRegularExpression('#Velho sem fim</a>.*?<span class="status-badge">Terminado</span>#s', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('Destaque há mais de 30 dias', $this->body());

        // Hidden ones are never reviewed.
        $this->_publishedDaysAgo(['Recente'], 40);
        $recent = $this->_highlight('Recente');
        $this->get(self::HOST, '/gestao/destaques/' . $recent->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/destaques/' . $recent->id . '/editar', self::WITHOUT_JS + [self::FORM => array_diff_key($this->_fields('Recente', '/agenda'), ['published' => true])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertNull($this->_highlight('Recente')->published_at);
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('Destaque há mais de 30 dias', $this->body());
    }

/**
 * Moves the publication of some highlights to some days ago.
 *
 * @param array<int, string> $titles Titles.
 * @param int $days Days ago.
 * @return void
 */
    private function _publishedDaysAgo(array $titles, int $days): void {
        $this->withTenant($this->_tenant, fn () => TableRegistry::get('Highlights.Highlights')->updateAll(['published_at' => gmdate('Y-m-d H:i:s', strtotime(sprintf('-%d days', $days)))], ['title IN' => $titles]));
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
        return $extra + ['title' => $title, 'label' => '', 'subtitle' => 'Uma frase.', 'link_url' => $link, 'published' => '1', 'ends_at' => '', 'image_focus' => '50-50'];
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

        return ['photos' => [['name' => 'destaque.png', 'type' => 'image/png', 'content' => $content]]];
    }

/**
 * The photo of a highlight (its cover), or null.
 *
 * @param \Nata\ORM\Entity $highlight Highlight.
 * @return \Nata\ORM\Entity|null
 */
    private function _photo(Entity $highlight): ?Entity {
        return $this->withTenant($this->_tenant, fn () => Photos::cover($highlight));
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
