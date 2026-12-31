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
use DateTimeImmutable;
use DateTimeZone;
use Nata\Cache\Cache;
use Nata\Core\Configure;
use TestCase\HttpTestCase;

/**
 * The weather through real requests, with IPMA's answer already in the cache
 * (the tests never call IPMA): the page (the warnings by district, one icon
 * per day, the breadcrumb and its item of the bar «agora» marked), the orange
 * warning in the bar of every page, the burning ban of a very high fire
 * danger and the place the data is from; and the page of a tenant without
 * the concelho's code.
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
        // A warning in force all day long, local time (the bar shows it only while it is in force).
        $localDay = new DateTimeImmutable('today', new DateTimeZone((string)Configure::read('Config.displayTimezone')));
        $warningStart = $localDay->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $warningEnd = $localDay->setTime(23, 59)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $this->withTenant($this->_tenant, fn () => Features::set('weather', true, ['place_label' => 'Concelho Real']));
        // Five days: the types and the probabilities of rain do not go together
        // (a clear day with 96 %), so only the type can decide the icon.
        $forecast = [];
        foreach ([[9, 'rain', 'Chuva', 90], [1, 'clear', 'Céu limpo', 96], [6, 'showers', 'Aguaceiros', 0], [17, 'fog', 'Nevoeiro ou nuvens baixas', 40], [19, 'thunder', 'Trovoada', 70]] as $index => [$type, $sky, $description, $rain]) {
            $forecast[] = ['date' => $localDay->modify('+' . $index . ' days')->format('Y-m-d'), 'min' => 9, 'max' => 17, 'type' => $type, 'sky' => $sky, 'description' => $description, 'rain' => $rain, 'wind_class' => 1];
        }
        $this->withTenant($this->_tenant, fn () => TenantCache::write('weather', ['concelho' => '1009', 'at' => time(), 'data' => [
            'place' => 'Leiria',
            'area' => 'distrito de Leiria',
            'point' => [39.74, -8.81],
            'current' => ['temperature' => 12.4, 'station' => 'Estação do teste', 'observed_at' => gmdate('Y-m-d H:00:00'), 'km' => 4.2, 'humidity' => 80, 'wind_kmh' => 12, 'wind_direction' => 'sudoeste'],
            'forecast' => $forecast,
            'warnings' => [
                $warning = ['type' => 'Vento', 'level' => 'orange', 'label' => 'Laranja', 'starts_at' => $warningStart, 'ends_at' => $warningEnd, 'text' => 'Rajadas até 90 km/h.'],
                ['type' => 'Nevoeiro', 'level' => 'yellow', 'label' => 'Amarelo', 'starts_at' => $warningStart, 'ends_at' => $warningEnd, 'text' => ''],
            ],
            'alerts' => [$warning],
            'fire' => ['level' => 4, 'label' => 'Muito elevado', 'burning_forbidden' => true],
            'fire_tomorrow' => null,
        ]], 'test_server'));

        $this->get('tempo.localhost', '/tempo');
        $this->assertSame(200, $this->statusCode());
        $body = $this->body();
        $this->assertStringContainsString('Rajadas até 90 km/h.', $body);
        $this->assertStringContainsString('não é permitido fazer queimas', $body);
        $this->assertStringContainsString('Fonte: IPMA', $body);
        // Where to register a burn: ICNF; without the service of the junta, only that.
        $this->assertStringContainsString('href="https://fogos.icnf.pt/queimasqueimadas" class="more-link">Registar uma queima (ICNF)</a>', $body);
        $this->assertStringNotContainsString('Pedir à junta para registar', $body);
        $this->assertStringContainsString('Dados meteorológicos de Concelho Real.', $body);
        $this->assertStringContainsString('<p class="weather-now-temperature">12°</p>', $body);
        $this->assertStringContainsString('estação de Estação do teste', $body);
        $this->assertStringContainsString('· distrito de Leiria</span>', $body);
        // One card per warning, the most serious first, each with what to do.
        $this->assertSame(2, substr_count($body, '<article aria-labelledby="weather-warning-'));
        $this->assertMatchesRegularExpression('#weather-warning is-orange.*?Aviso laranja.*?O que fazer.*?ligue <strong>112</strong>.*?weather-warning is-yellow#s', $body);
        // Where the page is, and its item of the bar marked, without the arrow.
        // (Here «Tempo e avisos» is the only entry of «A Freguesia», a link to
        // this same page, so the group is not repeated.)
        $this->assertMatchesRegularExpression('#<nav aria-label="Caminho" class="breadcrumb">\s*<ol>\s*<li><a href="/">Início</a></li>\s*<li aria-current="page">Tempo e avisos</li>#', $body);
        $this->assertMatchesRegularExpression('#<a class="now-bar-link is-current" href="/tempo" aria-current="page">(?:(?!</a>).)*</a>#s', $body);
        $this->assertDoesNotMatchRegularExpression('#aria-current="page">(?:(?!</a>).)*now-bar-chevron(?:(?!</a>).)*</a>#s', $body);

        // Every day of the next days has exactly one icon: the one of its sky.
        preg_match_all('#<li class="forecast-day[^"]*">(.*?)</li>#s', $body, $days);
        $this->assertCount(5, $days[1]);
        foreach ($days[1] as $index => $day) {
            $this->assertSame(1, substr_count($day, '<svg'), 'Day ' . $index);
            $this->assertStringContainsString('stroke-linejoin="round"><', $day, 'Drawn with a stroke: the Ágora icons have no sky.');
        }
        $this->assertStringContainsString('Céu limpo', $days[1][1]);
        $this->assertStringContainsString('Chuva: 96%', $days[1][1]);
        $this->assertStringContainsString('<circle cx="12" cy="12" r="4.5"/>', $days[1][1], 'The sun, whatever the rain.');

        $this->get('tempo.localhost', '/');
        // The bar «agora» of every page: only the temperature now (the rest is
        // on /tempo) and, with a warning in force now, the warning.
        $this->assertMatchesRegularExpression('#<a class="now-bar-link" href="/tempo">\s*<svg[^>]*>\s*<g[^>]*><path d="M7.5 14h10.*?<span class="sr-only">Temperatura agora: </span>\s*<strong>12°</strong>\s*(<span class="sr-only">[^<]+</span>\s*)?<span class="now-bar-alert is-orange now-bar-alert-inline">.*?Aviso laranja: vento#s', $this->body());
        $this->assertStringNotContainsString('9° a 17°', $this->body());
        $this->assertMatchesRegularExpression('#<span class="now-bar-alert is-orange now-bar-alert-inline">.*?<span class="now-bar-text">Aviso laranja: vento</span><span class="sr-only">, até às 23h59</span></span>#s', $this->body(), 'Until when, for screen readers.');
        $this->assertStringNotContainsString('now-bar-alert-line', $this->body(), 'On the phone, the badge beside the temperature: no second line.');
        $this->get('tempo.localhost', '/pesquisa');
        $this->assertStringContainsString('Aviso laranja: vento', $this->body(), 'On every page.');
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
