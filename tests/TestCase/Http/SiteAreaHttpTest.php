<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use TestCase\HttpTestCase;

/**
 * The product site's area (App\Core\Site\SiteArea): its own host, without a
 * freguesia, served by the site plugin (here the test plugin of
 * tests/fixtures/site, on the base domain junta-aberta.test).
 */
class SiteAreaHttpTest extends HttpTestCase {

/**
 * Host of the site in the tests (tests/bootstrap.php).
 *
 * @var string
 */
    public const SITE_HOST = 'junta-aberta.test';

/**
 * The site host answers with the plugin's pages, without a freguesia.
 *
 * @return void
 */
    public function testSiteHostServesThePlugin(): void {
        $this->get(self::SITE_HOST, '/');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('test-site-home', $this->body());

        $this->get(self::SITE_HOST, '/sobre');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('test-site-about', $this->body());
    }

/**
 * On the site host, no route of the freguesias nor of the platform answers.
 *
 * @return void
 */
    public function testSiteHostRefusesOtherAreas(): void {
        foreach (['/entrar', '/gestao', '/noticias', '/pesquisa', '/freguesias', '/auditoria', '/ruas'] as $path) {
            $this->get(self::SITE_HOST, $path);
            $this->assertSame(404, $this->statusCode(), $path);
        }
    }

/**
 * The site's paths never answer with the site on a freguesia or on the
 * platform host.
 *
 * @return void
 */
    public function testSiteRoutesStayOnTheirHost(): void {
        $this->createTenant('vale', ['domain' => 'vale.junta-aberta.test']);

        $this->get('vale.junta-aberta.test', '/');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('test-site-home', $this->body());

        $this->get('vale.junta-aberta.test', '/sobre');
        $this->assertSame(404, $this->statusCode());

        $this->get(self::PLATFORM_HOST, '/sobre');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * A host that is neither the site, the platform nor a freguesia stays a 404.
 *
 * @return void
 */
    public function testUnknownHostIsStillNotFound(): void {
        $this->get('outro.example', '/');
        $this->assertSame(404, $this->statusCode());
        $this->assertStringNotContainsString('test-site-home', $this->body());
    }

}
