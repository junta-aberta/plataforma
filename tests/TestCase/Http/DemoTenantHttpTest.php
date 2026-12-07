<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use TestCase\HttpTestCase;

/**
 * Through real requests: a demonstration freguesia (tenants.demo) says so on
 * every page and stays out of the search engines; a real one does not. The
 * footer always credits Junta Aberta, and shows who maintains the sites only
 * when the installation says so.
 */
class DemoTenantHttpTest extends HttpTestCase {

/**
 * The band, the noindex (meta, header and robots.txt) only on the demonstration.
 *
 * @return void
 */
    public function testDemonstrationIsMarkedAndNotIndexed(): void {
        $this->createTenant('demo', ['demo' => 1]);
        $this->createTenant('real');

        $this->get('demo.localhost', '/');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('<p class="demo-banner"><strong>Site de demonstração.</strong> <span>Os conteúdos são de exemplo', $this->body());
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $this->body());
        $this->assertSame('noindex, nofollow', $this->header('X-Robots-Tag'));
        $this->get('demo.localhost', '/robots.txt');
        $this->assertSame(200, $this->statusCode());
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->body());

        $this->get('real.localhost', '/');
        $this->assertStringNotContainsString('demo-banner', $this->body());
        $this->assertStringNotContainsString('name="robots"', $this->body());
        $this->assertNull($this->header('X-Robots-Tag'));
        $this->get('real.localhost', '/robots.txt');
        $this->assertStringContainsString("Disallow: /gestao\n", $this->body());
        $this->assertStringNotContainsString("Disallow: /\n", $this->body());
    }

/**
 * "Site feito com Junta Aberta" is always there, with the link; "Mantido por"
 * only when configured, its link only for an http(s) address.
 *
 * @return void
 */
    public function testFooterCredit(): void {
        $this->createTenant('credit');
        $credit = 'Site feito com <a href="https://junta-aberta.pt">Junta Aberta</a>, software livre (EUPL-1.2).';

        $this->get('credit.localhost', '/');
        $this->assertStringContainsString($credit, $this->body());
        $this->assertStringNotContainsString('Mantido por', $this->body());

        $this->configureServer(['Installation.maintainer' => ['name' => 'Empresa Exemplo', 'url' => 'https://empresa.example']]);
        $this->get('credit.localhost', '/');
        $this->assertStringContainsString($credit, $this->body());
        $this->assertStringContainsString('<p>Mantido por <a href="https://empresa.example">Empresa Exemplo</a>.</p>', $this->body());

        $this->configureServer(['Installation.maintainer' => ['name' => 'Empresa Exemplo', 'url' => 'javascript:alert(1)']]);
        $this->get('credit.localhost', '/');
        $this->assertStringContainsString('<p>Mantido por Empresa Exemplo.</p>', $this->body());
        $this->assertStringContainsString($credit, $this->body());
    }

}
