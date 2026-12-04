<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Core\Cache\TenantCache;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\Cache\Cache;
use TestCase\HttpTestCase;

/**
 * The weather through real requests, with IPMA's answer already in the cache
 * (the tests never call IPMA): the page, the orange warning in the alert band
 * of the home page, the burning ban of a very high fire danger and the place
 * the data is from; and the page of a tenant without the concelho's code.
 */
class WeatherHttpTest extends HttpTestCase {

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the weather feature and the concelho of Leiria.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('tempo', ['concelho_code' => '1009']);
        $this->setFeatures($this->_tenant, ['weather' => true]);
        // The cache of the test server: its own folder, the application's prefix.
        Cache::config('test_server', ['engine' => ['File'], 'path' => self::serverTmp() . 'cache', 'prefix' => 'junta_aberta_', 'duration' => 60, 'lock' => false, 'serialize' => 'php']);
    }

/**
 * Removes the cached weather.
 *
 * @return void
 */
    protected function tearDown(): void {
        $this->withTenant($this->_tenant, fn () => TenantCache::delete('weather', 'test_server'));
        parent::tearDown();
    }

/**
 * Page and home page from the cached weather.
 *
 * @return void
 */
    public function testPageAndAlert(): void {
        $today = gmdate('Y-m-d');
        $this->withTenant($this->_tenant, fn () => Features::set('weather', true, ['place_label' => 'Concelho Real']));
        $this->withTenant($this->_tenant, fn () => TenantCache::write('weather', ['concelho' => '1009', 'at' => time(), 'data' => [
            'place' => 'Leiria',
            'forecast' => [['date' => $today, 'min' => 9, 'max' => 17, 'type' => 9, 'description' => 'Chuva', 'rain' => 90]],
            'warnings' => [$warning = ['type' => 'Vento', 'level' => 'orange', 'label' => 'Laranja', 'starts_at' => $today . ' 06:00:00', 'ends_at' => $today . ' 23:00:00', 'text' => 'Rajadas até 90 km/h.']],
            'alerts' => [$warning],
            'fire' => ['level' => 4, 'label' => 'Muito elevado', 'burning_forbidden' => true],
            'fire_tomorrow' => null,
        ]], 'test_server'));

        $this->get('tempo.localhost', '/tempo');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Rajadas até 90 km/h.', $this->body());
        $this->assertStringContainsString('não é permitido fazer queimas', $this->body());
        $this->assertStringContainsString('Fonte: IPMA', $this->body());
        $this->assertStringContainsString('Dados meteorológicos de Concelho Real.', $this->body());

        $this->get('tempo.localhost', '/');
        $this->assertStringContainsString('Aviso laranja do IPMA', $this->body());
        $this->assertStringContainsString('Vento', $this->body());
        $this->assertStringContainsString('Dados meteorológicos de Concelho Real.', $this->body());
    }

/**
 * Without the concelho's code there is nothing to ask IPMA.
 *
 * @return void
 */
    public function testWithoutConcelho(): void {
        $tenant = $this->createTenant('semconcelho');
        $this->setFeatures($tenant, ['weather' => true]);
        $this->get('semconcelho.localhost', '/tempo');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Não foi possível obter a informação do IPMA', $this->body());
        $this->get('semconcelho.localhost', '/');
        $this->assertStringNotContainsString('do IPMA', $this->body());
        $this->assertStringNotContainsString('Dados meteorológicos de', $this->body());
    }

}
