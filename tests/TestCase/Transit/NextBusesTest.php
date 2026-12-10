<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Transit;

use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;
use Transit\Service\NextBuses;
use Transit\Service\TransitImport;

/**
 * What the site shows of the stored departures, at a fixed moment (Thursday
 * 10 December 2026, 10:00 in Lisbon): every departure left today, the first
 * Transit.perStop at once and the others apart, the last of the day; the
 * near ones as «agora» and «dentro de N min» up to Transit.relativeMinutes;
 * with none today, the next one; a train by its kind and number; only the
 * current batch of each network; the bus stops before the stations; the
 * title from the networks.
 */
class NextBusesTest extends DatabaseTestCase {

/**
 * The networks offered before the test.
 *
 * @var mixed
 */
    private mixed $_networks;

/**
 * The freguesia.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A bus network and a railway offered; the freguesia uses both, with stops
 * and departures stored as the import writes them.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_networks = Configure::read('Transit.networks');
        Configure::write('Transit.networks', [
            'teste' => ['label' => 'Rede de Teste', 'source' => 'Exemplo', 'sourceUrl' => 'https://autocarros.example', 'licence' => 'CC BY 4.0', 'licenceUrl' => 'https://creativecommons.org/licenses/by/4.0/'],
            'comboios' => ['label' => 'Comboios de Teste', 'mode' => 'rail', 'source' => 'Exemplo', 'sourceUrl' => 'https://comboios.example', 'licence' => 'sem licença declarada', 'licenceUrl' => 'https://comboios.example', 'routeNames' => ['R' => 'Regional', 'Linha *' => 'Urbano']],
        ]);
        $this->_tenant = $this->createTenant('proximos');
        $this->withTenant($this->_tenant, function (): void {
            Features::set('transit', true, ['networks' => ['teste', 'comboios'], 'state' => ['teste' => ['batch' => 'b1'], 'comboios' => ['batch' => 'b2']]]);
            $stops = TableRegistry::get('Transit.TransitStops');
            $stops->save(['network' => 'teste', 'stop_code' => 'S1', 'name' => 'Largo da Igreja', 'routes' => '10', 'mode' => 'bus', 'selected' => 1]);
            $stops->save(['network' => 'teste', 'stop_code' => 'S2', 'name' => 'Centro', 'routes' => '10', 'mode' => 'bus', 'selected' => 1]);
            $stops->save(['network' => 'comboios', 'stop_code' => 'C1', 'name' => 'Guimarães', 'routes' => 'R', 'mode' => 'rail', 'selected' => 1]);
            $departures = TableRegistry::get('Transit.TransitDepartures');
            foreach (['09:58:00', '10:00:30', '10:10:00', '10:30:00', '10:45:00', '11:00:00', '12:00:00', '13:00:00'] as $time) {
                $departures->save(['network' => 'teste', 'batch' => 'b1', 'stop_code' => 'S1', 'departs_at' => '2026-12-10 ' . $time, 'route' => '10', 'mode' => 'bus', 'headsign' => 'Centro', 'circular' => 0]);
            }
            $departures->save(['network' => 'teste', 'batch' => 'b1', 'stop_code' => 'S1', 'departs_at' => '2026-12-11 08:00:00', 'route' => '10', 'mode' => 'bus', 'headsign' => 'Centro', 'circular' => 0]);
            $departures->save(['network' => 'teste', 'batch' => 'b1', 'stop_code' => 'S2', 'departs_at' => '2026-12-11 08:00:00', 'route' => '10', 'mode' => 'bus', 'headsign' => null, 'circular' => 1]);
            $departures->save(['network' => 'teste', 'batch' => 'old', 'stop_code' => 'S2', 'departs_at' => '2026-12-10 11:00:00', 'route' => '10', 'mode' => 'bus', 'headsign' => 'Centro', 'circular' => 0]);
            $departures->save(['network' => 'comboios', 'batch' => 'b2', 'stop_code' => 'C1', 'departs_at' => '2026-12-10 10:20:00', 'route' => 'R', 'mode' => 'rail', 'trip_name' => '860', 'headsign' => 'Porto Campanhã', 'circular' => 0]);
            $departures->save(['network' => 'comboios', 'batch' => 'b2', 'stop_code' => 'C1', 'departs_at' => '2026-12-10 11:20:00', 'route' => 'Linha de Braga', 'mode' => 'rail', 'trip_name' => '15001', 'headsign' => 'Braga', 'circular' => 0]);
        });
    }

/**
 * Restores the networks offered.
 *
 * @return void
 */
    protected function tearDown(): void {
        Configure::write('Transit.networks', $this->_networks);
        parent::tearDown();
    }

/**
 * The panels of the stops at 10:00.
 *
 * @return void
 */
    public function testStops(): void {
        $stops = $this->withTenant($this->_tenant, fn (): array => (new NextBuses(new DateTimeImmutable('2026-12-10 10:00:00', new DateTimeZone('Europe/Lisbon'))))->stops());
        $this->assertSame(['Centro', 'Largo da Igreja', 'Guimarães'], array_column($stops, 'name'), 'The bus stops first, then the stations.');

        [$centre, $church, $station] = $stops;
        $this->assertSame([], $centre['departures'], 'Only tomorrow: not the old batch\'s 11:00.');
        $this->assertSame('amanhã', $centre['next']['day']);
        $this->assertSame('08h00', $centre['next']['time']);
        $this->assertTrue($centre['next']['circular']);

        $this->assertSame(['agora', 'dentro de 10 min', 'dentro de 30 min', null, null], array_column($church['departures'], 'relative'), 'The one that left 2 minutes ago is gone; up to 30 minutes, the minutes.');
        $this->assertSame(['10h00', '10h10', '10h30', '10h45', '11h00'], array_column($church['departures'], 'time'));
        $this->assertSame(['12h00', '13h00'], array_column($church['more'], 'time'), 'The rest of today, not tomorrow.');
        $this->assertSame('13h00', $church['last']['time']);
        $this->assertNull($church['next']);
        $this->assertSame('Rede de Teste', $church['network']);

        $this->assertSame('rail', $station['mode']);
        $this->assertSame(['Regional 860', 'Urbano 15001'], array_column($station['departures'], 'train'));
        $this->assertSame(['dentro de 20 min', null], array_column($station['departures'], 'relative'));
        $this->assertNull($station['last'], 'All in sight: no «Ver todas».');
    }

/**
 * The home page's next departures, the sources and the title.
 *
 * @return void
 */
    public function testNextAndSources(): void {
        $result = $this->withTenant($this->_tenant, function (): array {
            $buses = new NextBuses(new DateTimeImmutable('2026-12-10 10:00:00', new DateTimeZone('Europe/Lisbon')));

            return [$buses->next(3), $buses->sources(), TransitImport::title()];
        });
        [$next, $sources, $title] = $result;
        $this->assertSame(['10h00', '10h10', '10h20'], array_column($next, 'time'));
        $this->assertSame(['Largo da Igreja', 'Largo da Igreja', 'Guimarães'], array_column($next, 'stop'));
        $this->assertSame(['Rede de Teste', 'Comboios de Teste'], array_column($sources, 'label'));
        $this->assertSame('Próximos autocarros e comboios', $title);

        $this->withTenant($this->_tenant, fn () => TransitImport::saveNetworks(['comboios']));
        $this->assertSame('Próximos comboios', $this->withTenant($this->_tenant, fn (): string => TransitImport::title()));
        $this->assertSame(0, $this->withTenant($this->_tenant, fn (): int => TableRegistry::get('Transit.TransitDepartures')->find()->andWhere(['TransitDepartures.network' => 'teste'])->count()), 'A network left takes its departures.');
    }

}
