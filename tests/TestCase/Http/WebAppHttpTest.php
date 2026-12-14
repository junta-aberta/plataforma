<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Controller\WebApp;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Theme\AppIcons;
use TestCase\HttpTestCase;

/**
 * The site of a freguesia as an installable app (App\Controller\WebApp): the
 * manifest with the name, the colour and the icons of the freguesia, the
 * service worker and the "no connection" page, linked from every page.
 */
class WebAppHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'app.localhost';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant without a coat of arms, open every day.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        // A colour with 7:1 for white text, used as it is (TenantColors).
        $this->_tenant = $this->createTenant('app', ['name' => 'União das Freguesias de Vale e Monte', 'primary_color' => '#1f4e8c', 'opening_hours' => array_fill_keys(range(1, 7), [['09:00', '17:00']])]);
    }

/**
 * Every page links the manifest and gives the colour of the browser's bar;
 * the manifest has the freguesia's name, short name, colour and icons.
 *
 * @return void
 */
    public function testManifest(): void {
        $this->get(self::HOST, '/');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<link rel="manifest" href="/manifest.webmanifest">', $this->body());
        $this->assertStringContainsString('<meta name="theme-color" content="#1f4e8c">', $this->body());
        $this->assertStringContainsString('class="now-bar', $this->body());

        $this->get(self::HOST, '/manifest.webmanifest');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringStartsWith('application/manifest+json', (string)$this->header('Content-Type'));
        $manifest = json_decode($this->body(), true);
        $this->assertSame('União das Freguesias de Vale e Monte', $manifest['name']);
        $this->assertSame('Vale e Monte', $manifest['short_name']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('pt-PT', $manifest['lang']);
        $this->assertSame('#1f4e8c', $manifest['theme_color']);
        $this->assertSame(AppIcons::PLATFORM_ICONS, $manifest['icons']);
    }

/**
 * The service worker keeps the "no connection" page and its files, with a
 * version; the page has the tenant's layout, without the opening hours, and
 * stays out of the search engines.
 *
 * @return void
 */
    public function testServiceWorkerAndOfflinePage(): void {
        $this->get(self::HOST, '/sw.js');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringStartsWith('application/javascript', (string)$this->header('Content-Type'));
        $this->assertSame('no-cache', $this->header('Cache-Control'));
        $script = $this->body();
        $this->assertStringNotContainsString('__', preg_replace('/\/\*.*?\*\//s', '', $script));
        $this->assertMatchesRegularExpression('/var VERSION = "[0-9a-f]{12}";/', $script);
        $this->assertStringContainsString('var OFFLINE_PATH = "/sem-ligacao";', $script);
        $this->assertMatchesRegularExpression('#"/css/app\.css\?v=[0-9]+"#', $script);
        $this->assertStringContainsString('"/fonts/noto-sans/noto-sans-latin-400-normal.woff2"', $script);

        $this->get(self::HOST, WebApp::OFFLINE_PATH);
        $this->assertSame(200, $this->statusCode());
        $this->assertSame('noindex', $this->header('X-Robots-Tag'));
        $this->assertStringContainsString('<h1 class="text-2xl-bold">Sem ligação à internet</h1>', $this->body());
        $this->assertStringContainsString('União das Freguesias de Vale e Monte', $this->body());
        $this->assertStringNotContainsString('class="now-bar', $this->body(), 'Nor the bar «agora»: it would be wrong when read.');
        $this->assertStringNotContainsString('opening-week', $this->body());
    }

/**
 * Short names: without "Freguesia de" and the like.
 *
 * @return void
 */
    public function testShortName(): void {
        $this->assertSame('Vale Exemplo', WebApp::shortName('Freguesia de Vale Exemplo'));
        $this->assertSame('Santa Maria', WebApp::shortName('Junta de Freguesia de Santa Maria'));
        $this->assertSame('Vale e Monte', WebApp::shortName('União das Freguesias de Vale e Monte'));
        $this->assertSame('Arcos', WebApp::shortName('Freguesia dos Arcos'));
        $this->assertSame('Vale', WebApp::shortName('Vale'));
    }

}
