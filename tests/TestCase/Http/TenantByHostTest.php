<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Tenancy\Middleware\ResolveTenant;
use App\Core\Tenancy\TenantContext;
use TestCase\HttpTestCase;

/**
 * Resolving the tenant by host, and features per tenant.
 */
class TenantByHostTest extends HttpTestCase {

/**
 * The tenant's own domain and the platform subdomain lead to the same tenant; the
 * page shows its identity.
 *
 * @return void
 */
    public function testOwnDomainAndSubdomain(): void {
        $this->createTenant('vale', ['name' => 'Freguesia de Vale Teste', 'domain' => 'junta.vale-teste.pt']);

        foreach (['junta.vale-teste.pt', 'JUNTA.Vale-Teste.pt:443', 'vale.junta-aberta.test'] as $host) {
            $this->get($host, '/');
            $this->assertSame(200, $this->statusCode(), $host);
            $this->assertStringContainsString('Freguesia de Vale Teste', $this->body(), $host);
        }
        $this->assertFalse(TenantContext::isSet());
    }

/**
 * Host without a tenant: 404 before any controller, without the identity of any tenant.
 *
 * @return void
 */
    public function testHostWithoutTenantGives404(): void {
        $this->createTenant('vale', ['name' => 'Freguesia de Vale Teste']);
        // The base domain is the product site's host in the tests (SiteAreaHttpTest): here, without the site.
        $this->configureServer(['Site.host' => '']);

        foreach (['outro.localhost', 'vale.junta-aberta.test.evil.pt', 'a.vale.junta-aberta.test', 'junta-aberta.test'] as $host) {
            $this->get($host, '/');
            $this->assertSame(404, $this->statusCode(), $host . ' should give 404.');
            $this->assertStringNotContainsString('Freguesia de Vale Teste', $this->body(), $host);
        }
    }

/**
 * Inactive tenant: 404.
 *
 * @return void
 */
    public function testInactiveTenantGives404(): void {
        $this->createTenant('inativa', ['active' => 0]);

        $this->get('inativa.localhost', '/');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * Host normalisation.
 *
 * @return void
 */
    public function testHostNormalization(): void {
        $this->assertSame('junta.exemplo.pt', ResolveTenant::normalizeHost(' Junta.Exemplo.PT:8080 '));
        $this->assertSame('vale', ResolveTenant::subdomainSlug('vale.junta-aberta.test'));
        $this->assertNull(ResolveTenant::subdomainSlug('a.b.junta-aberta.test'));
        $this->assertNull(ResolveTenant::subdomainSlug('junta-aberta.test'));
    }

/**
 * Routes of a disabled feature give 404; enabled ones give 200. The home page only
 * shows the sections of the enabled features.
 *
 * @return void
 */
    public function testFeaturesPerTenant(): void {
        $withNews = $this->createTenant('com-noticias');
        $withoutNews = $this->createTenant('sem-noticias');
        $this->setFeatures($withNews, ['news' => true, 'notices' => true, 'events' => false]);
        $this->setFeatures($withoutNews, ['news' => false, 'notices' => false, 'events' => true]);

        $this->get('com-noticias.localhost', '/noticias');
        $this->assertSame(200, $this->statusCode());

        $this->get('sem-noticias.localhost', '/noticias');
        $this->assertSame(404, $this->statusCode(), 'A disabled feature should give 404.');

        $this->get('com-noticias.localhost', '/');
        $this->assertStringNotContainsString('id="home-news"', $this->body(), 'No news yet: no block.');
        $this->assertStringNotContainsString('id="home-upcoming"', $this->body());
        $this->assertStringContainsString('href="/noticias"', $this->body());

        $this->get('sem-noticias.localhost', '/');
        $this->assertStringNotContainsString('id="home-news"', $this->body());
        $this->assertStringNotContainsString('id="home-upcoming"', $this->body(), 'No events coming: no section.');
        $this->assertStringContainsString('href="/agenda"', $this->body());
        $this->assertStringNotContainsString('href="/noticias"', $this->body());
    }

/**
 * Without a row in tenant_features, the feature is disabled.
 *
 * @return void
 */
    public function testFeatureWithoutConfigurationIsDisabled(): void {
        $this->createTenant('nova');

        $this->assertSame(404, $this->get('nova.localhost', '/agenda')['status']);
    }

}
