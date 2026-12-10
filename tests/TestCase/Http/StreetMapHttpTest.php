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
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use TestCase\Fixture\MapFixtures;
use TestCase\HttpTestCase;

/**
 * The freguesia's map through real requests: the issue form shows it only
 * when the freguesia has one, /mapa/rua gives the nearest street, a report
 * keeps the pin's point, and the management shows it on the map.
 */
class StreetMapHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'mapas.localhost';

/**
 * Field prefix of the report form.
 *
 * @var string
 */
    private const FORM = 'issue__report';

/**
 * Password of the staff account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the issues feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('mapas');
        $this->setFeatures($this->_tenant, ['issues' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@mapas.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Deletes the tiles written.
 *
 * @return void
 */
    protected function tearDown(): void {
        foreach (glob(StreetMap::absolutePath('tenants') . DS . '*' . DS . StreetMap::TILES_FOLDER . DS . '*.pmtiles') ?: [] as $file) {
            unlink($file);
        }
        parent::tearDown();
    }

/**
 * Without a map, the form is as before; with it, the map comes before the
 * address, with its files served by the installation.
 *
 * @return void
 */
    public function testFormShowsTheMapOnlyWithOne(): void {
        $this->get(self::HOST, '/ocorrencias/nova');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('data-street-map', $this->body());
        $this->assertStringContainsString('data-geolocation', $this->body());

        $this->_makeMap();
        $this->get(self::HOST, '/ocorrencias/nova');
        $body = $this->body();
        $this->assertStringContainsString('data-street-map', $body);
        $this->assertMatchesRegularExpression('#href="/map/maplibre-gl\.css\?v=\d+"#', $body);
        $this->assertMatchesRegularExpression('#src="/map/pmtiles\.js\?v=\d+" defer#', $body);
        $this->assertMatchesRegularExpression('#<script type="module" src="/js/street-map\.js\?v=\d+">#', $body);
        $this->assertStringContainsString('&quot;maplibre&quot;:&quot;/map/maplibre-gl.mjs?v=', $body);
        $this->assertMatchesRegularExpression('#&quot;tiles&quot;:&quot;/tenants/\d+/map/[0-9a-f-]+\.pmtiles&quot;#', $body);
        $this->assertLessThan(strpos($body, 'data-street-map'), strpos($body, 'data-geolocation'), 'The phone\'s location first.');
        $this->assertLessThan(strpos($body, '[address]'), strpos($body, 'data-street-map'), 'The map before the address.');
        $this->assertStringNotContainsString('data-map-readonly', $body);
    }

/**
 * /mapa/rua: the nearest street and whether the point is inside; nothing
 * without a map or with a bad point.
 *
 * @return void
 */
    public function testNearestStreet(): void {
        $this->get(self::HOST, '/mapa/rua?lat=40.0&lng=-8.0');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('application/json', (string)$this->header('Content-Type'));
        $this->assertSame(['street' => null, 'inside' => null], json_decode($this->body(), true));

        $this->_makeMap();
        $this->get(self::HOST, '/mapa/rua?lat=40.0003&lng=-8.0');
        $this->assertSame(['street' => 'Rua da Escola', 'inside' => true], json_decode($this->body(), true));
        $this->assertSame('noindex', $this->header('X-Robots-Tag'));
        $this->get(self::HOST, '/mapa/rua?lat=40.02&lng=-8.0');
        $this->assertSame(['street' => null, 'inside' => false], json_decode($this->body(), true));
        $this->get(self::HOST, '/mapa/rua?lat=abc&lng=-8.0');
        $this->assertSame(['street' => null, 'inside' => null], json_decode($this->body(), true));
        $this->get(self::HOST, '/mapa/rua?lat=91&lng=-8.0');
        $this->assertSame(['street' => null, 'inside' => null], json_decode($this->body(), true));
    }

/**
 * A report with the pin's point (no accuracy: it is not the phone's) keeps
 * it, and the management shows it on the map; an issue without a point has
 * no map.
 *
 * @return void
 */
    public function testManagementShowsThePin(): void {
        $this->_makeMap();
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@mapas.example', 'password' => self::PASSWORD]]);

        $this->get(self::HOST, '/ocorrencias/nova');
        $this->postMultipart(self::HOST, '/ocorrencias/nova', [self::FORM => $this->_report(['latitude' => '40.000300', 'longitude' => '-8.000000', 'location_accuracy' => ''])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/ocorrencias/nova');
        $this->postMultipart(self::HOST, '/ocorrencias/nova', [self::FORM => $this->_report(['latitude' => '', 'longitude' => '', 'location_accuracy' => ''])]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        [$withPoint, $withoutPoint] = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Issues.Issues')->find()->order(['Issues.id' => 'ASC'])->toArray());
        $this->assertSame(['40.000300', '-8.000000', null], [(string)$withPoint->latitude, (string)$withPoint->longitude, $withPoint->location_accuracy]);

        $this->get(self::HOST, '/gestao/ocorrencias/' . $withPoint->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('data-map-readonly', $this->body());
        $this->assertStringContainsString('&quot;point&quot;:[-8,40.0003]', $this->body());
        $this->assertStringContainsString('Ver a localização no OpenStreetMap', $this->body());

        $this->get(self::HOST, '/gestao/ocorrencias/' . $withoutPoint->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString('data-street-map', $this->body());
    }

/**
 * The map of the test tenant: a square around (-8, 40) with "Rua da Escola"
 * along latitude 40 (no real place).
 *
 * @return void
 */
    private function _makeMap(): void {
        $this->withTenant($this->_tenant, function () {
            $path = StreetMap::newTilesPath();
            file_put_contents(StreetMap::absolutePath($path), MapFixtures::pmtiles(['0/0/0' => gzencode('')]));
            StreetMap::replace(
                ['relation_id' => 1, 'name' => 'Freguesia Exemplo'] + StreetMap::boundary([[[-8.01, 39.99], [-7.99, 39.99], [-7.99, 40.01], [-8.01, 40.01], [-8.01, 39.99]]]),
                ['path' => $path, 'min_zoom' => 10, 'max_zoom' => 15, 'source' => 'teste'],
                [['name' => 'Rua da Escola', 'points' => [[-8.005, 40.0], [-7.995, 40.0]]]]
            );
        });
    }

/**
 * Fields of a report by the staff account (confirmed at once).
 *
 * @param array<string, string> $location Latitude, longitude and accuracy.
 * @return array<string, string>
 */
    private function _report(array $location): array {
        return $location + [
            'category' => 'lighting',
            'description' => 'Candeeiro apagado.',
            'address' => 'Rua da Escola',
            'landmark' => '',
            'reporter_name' => 'Funcionária',
            'reporter_email' => 'staff@mapas.example',
        ];
    }

}
