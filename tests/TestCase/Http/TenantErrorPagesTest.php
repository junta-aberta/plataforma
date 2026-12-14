<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Theme\TenantColors;
use TestCase\HttpTestCase;

/**
 * Errors inside a valid tenant show that tenant's identity; a host without a tenant
 * shows the neutral page.
 *
 * The access denied and internal error scenarios use the test-only path
 * /__test/throw/<status> of tests/Http/router.php, which throws inside the
 * request's tenant, right after the TenantErrorPages middleware.
 */
class TenantErrorPagesTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'erros.localhost';

/**
 * Disabled feature: 404 with the tenant layout.
 *
 * @return void
 */
    public function testDisabledFeatureShowsTheTenant(): void {
        $tenant = $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);
        $this->setFeatures($tenant, ['news' => false, 'events' => true]);

        $this->get(self::HOST, '/noticias');

        $this->assertSame(404, $this->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Página não encontrada');
        $this->assertStringContainsString('href="/agenda"', $this->body(), 'The tenant menu is present.');
    }

/**
 * Non-existent route in a tenant: 404 with the tenant layout.
 *
 * @return void
 */
    public function testNonExistentRouteShowsTheTenant(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);

        $this->get(self::HOST, '/nao-existe');

        $this->assertSame(404, $this->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Página não encontrada');
    }

/**
 * Access denied: 403 with the tenant layout.
 *
 * @return void
 */
    public function testAccessDeniedShowsTheTenant(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);

        $this->get(self::HOST, '/__test/throw/403');

        $this->assertSame(403, $this->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Acesso negado');
    }

/**
 * Internal error (without debug): 500 with the tenant layout, without revealing the exception.
 *
 * @return void
 */
    public function testInternalErrorShowsTheTenant(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);
        $this->configureServer(['debug' => false]);

        $this->get(self::HOST, '/__test/throw/500');

        $this->assertSame(500, $this->statusCode());
        $this->_assertTenantPage('Freguesia de Erros Teste', 'Não foi possível mostrar esta página');
        $this->assertStringNotContainsString('secret internal detail', $this->body());
    }

/**
 * In debug mode, 5xx errors go on to the global handler: the page is rendered
 * after the tenant context was cleared (neutral layout), not by TenantErrorPages.
 *
 * @return void
 */
    public function testInternalErrorInDebugGoesToTheHandler(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);
        $this->configureServer(['debug' => true]);

        $this->get(self::HOST, '/__test/throw/500');

        $this->assertSame(500, $this->statusCode());
        $this->assertStringContainsString('<title>Não foi possível mostrar esta página</title>', $this->body());
        $this->assertStringNotContainsString('Freguesia de Erros Teste', $this->body(), 'Not the tenant page of TenantErrorPages.');
        $this->assertStringNotContainsString('--tenant-primary:' . $this->_tenantPrimary(), $this->body());
    }

/**
 * Host without a tenant: ResolveTenant throws 404 before the error middleware, and
 * the global handler renders the neutral page.
 *
 * @return void
 */
    public function testHostWithoutTenantHasNeutralPage(): void {
        $this->createTenant('erros', ['name' => 'Freguesia de Erros Teste']);
        $this->configureServer(['debug' => false]);

        $this->get('desconhecido.localhost', '/');

        $body = $this->body();
        $this->assertSame(404, $this->statusCode());
        $this->assertStringContainsString('Página não encontrada', $body);
        $this->assertStringNotContainsString('Freguesia de Erros Teste', $body);
        $this->assertStringNotContainsString('--tenant-primary:', $body);
        $this->assertStringNotContainsString('<header', $body);
    }

/**
 * Confirms that the last response has the tenant identity and the error title.
 *
 * @param string $tenantName Tenant name.
 * @param string $title Error title.
 * @return void
 */
    private function _assertTenantPage(string $tenantName, string $title): void {
        $body = $this->body();
        $this->assertStringContainsString('<title>' . $title . ' · ' . $tenantName . '</title>', $body);
        $this->assertStringContainsString('<h1 class="text-2xl-bold">' . $title . '</h1>', $body);
        $this->assertMatchesRegularExpression('#<header class="site-header">.*' . preg_quote($tenantName, '#') . '#s', $body);
        $this->assertStringContainsString('--tenant-primary:' . $this->_tenantPrimary(), $body);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $body);
    }


/**
 * The primary colour that the test tenant (#1f5f8b) gets on its pages.
 *
 * @return string
 */
    private function _tenantPrimary(): string {
        return TenantColors::calculate('#1f5f8b', null)['variables']['--tenant-primary'];
    }

}
