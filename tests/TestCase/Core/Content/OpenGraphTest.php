<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Content;

use App\Core\Content\OpenGraph;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Open Graph: the freguesia's defaults (cover photo, else coat of arms), what
 * a page adds, the copy of 1280 px of a large image and the description cut
 * at a word.
 */
class OpenGraphTest extends TestCase {

/**
 * The copy of 1280 px of a larger image, the original of a smaller one.
 *
 * @return void
 */
    public function testImage(): void {
        $this->assertSame(['path' => 'tenants/1/news/a-1280w.jpg', 'width' => 1280, 'height' => 720, 'alt' => 'Praça'], OpenGraph::image('tenants/1/news/a.jpg', 1920, 1080, 'Praça'));
        $this->assertSame(['path' => 'tenants/1/news/b.jpg', 'width' => 800, 'height' => 600, 'alt' => 'Praça'], OpenGraph::image('tenants/1/news/b.jpg', 800, 600, 'Praça'));
        $this->assertNull(OpenGraph::image(null, null, null, ''));
    }

/**
 * The tags of a page.
 *
 * @return void
 */
    public function testTags(): void {
        $tenant = new Tenant(['name' => 'Freguesia de Vale', 'domain' => 'vale.example', 'coat_of_arms_path' => 'tenants/1/coat_of_arms/b.png']);

        $tags = self::_byProperty(OpenGraph::tags($tenant, '/noticias?page=2', 'Notícias', ''));
        $this->assertSame('website', $tags['og:type']);
        $this->assertSame('Notícias', $tags['og:title']);
        $this->assertSame('https://vale.example/noticias', $tags['og:url']);
        $this->assertSame('https://vale.example/tenants/1/coat_of_arms/b.png', $tags['og:image']);
        $this->assertSame('Brasão da Freguesia de Vale', $tags['og:image:alt']);
        $this->assertSame('summary', $tags['twitter:card']);
        $this->assertArrayNotHasKey('og:description', $tags);

        $tenant->set(['cover_path' => 'tenants/1/cover/c.jpg', 'cover_width' => 2400, 'cover_height' => 1200, 'cover_alt' => 'O vale']);
        $long = str_repeat('palavra ', 60);
        $tags = self::_byProperty(OpenGraph::tags($tenant, '', '', $long, [
            'type' => 'article',
            'published_time' => new DateTimeImmutable('2026-12-09 10:00', new DateTimeZone('UTC')),
        ]));
        $this->assertSame('Freguesia de Vale', $tags['og:title'], 'The home page: the name.');
        $this->assertSame('https://vale.example/', $tags['og:url']);
        $this->assertSame('https://vale.example/tenants/1/cover/c-1280w.jpg', $tags['og:image']);
        $this->assertSame('640', $tags['og:image:height']);
        $this->assertSame('summary_large_image', $tags['twitter:card']);
        $this->assertSame('2026-12-09T10:00:00+00:00', $tags['article:published_time']);
        $this->assertStringEndsWith('palavra…', $tags['og:description']);
        $this->assertLessThanOrEqual(OpenGraph::DESCRIPTION_LENGTH, mb_strlen($tags['og:description']));

        $this->assertSame(['name', 'twitter:card'], array_slice(array_values(array_filter(OpenGraph::tags($tenant, '/', '', ''), fn ($tag) => $tag[0] === 'name'))[0], 0, 2));
    }

/**
 * Tags by property.
 *
 * @param array $tags OpenGraph::tags().
 * @return array<string, string>
 */
    private static function _byProperty(array $tags): array {
        return array_column($tags, 2, 1);
    }

}
