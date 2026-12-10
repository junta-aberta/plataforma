<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\FreguesiaMap;
use App\Core\Streets\Map\OsmClient;
use App\Core\Streets\Map\Pmtiles;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use RuntimeException;
use TestCase\DatabaseTestCase;
use TestCase\Fixture\MapFixtures;

/**
 * freguesia_map: the boundary from the OpenStreetMap API (a fake answer), the
 * tiles from a PMTiles source (a synthetic file) and the streets read from
 * them; then the nearest street and the inside of the freguesia.
 */
class FreguesiaMapTest extends DatabaseTestCase {

/**
 * Centre of the synthetic freguesia (no real place is named).
 *
 * @var array{0: float, 1: float}
 */
    private const CENTRE = [-8.0, 40.0];

/**
 * Synthetic tiles source.
 *
 * @var string
 */
    private string $_source = '';

/**
 * Latitude of the "Rua da Escola" line.
 *
 * @var float
 */
    private float $_streetLatitude = 0.0;

/**
 * Builds the synthetic source: zoom 15 around the centre, with two streets
 * and a motorway in the centre's tile.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $tiles = [];
        [$centreX, $centreY] = Pmtiles::tileAt(self::CENTRE[0], self::CENTRE[1], 15);
        for ($x = $centreX - 4; $x <= $centreX + 4; $x++) {
            for ($y = $centreY - 4; $y <= $centreY + 4; $y++) {
                $features = [];
                if ($x === $centreX && $y === $centreY) {
                    $features = [
                        ['properties' => ['name' => 'Rua da Escola', 'kind' => 'minor_road'], 'points' => [[0, 2048], [4096, 2048]]],
                        ['properties' => ['name' => 'Travessa do Moinho', 'kind' => 'minor_road'], 'points' => [[4000, 0], [4000, 4096]]],
                        ['properties' => ['name' => 'Autoestrada', 'kind' => 'highway'], 'points' => [[0, 2100], [4096, 2100]]],
                    ];
                }
                $tiles["15/$x/$y"] = gzencode(MapFixtures::vectorTile('roads', $features));
            }
        }
        $this->_source = (string)tempnam(sys_get_temp_dir(), 'map');
        file_put_contents($this->_source, MapFixtures::pmtiles($tiles));
        $this->_streetLatitude = rad2deg(atan(sinh(M_PI * (1 - 2 * ($centreY + 0.5) / (1 << 15)))));
    }

/**
 * Deletes the source and the tiles written.
 *
 * @return void
 */
    protected function tearDown(): void {
        if (is_file($this->_source)) {
            unlink($this->_source);
        }
        foreach (glob(StreetMap::absolutePath('tenants') . DS . '*' . DS . StreetMap::TILES_FOLDER . DS . '*.pmtiles') ?: [] as $file) {
            unlink($file);
        }
        parent::tearDown();
    }

/**
 * The map is made, the nearest street found, the second run replaces the
 * tiles file; another freguesia has no map.
 *
 * @return void
 */
    public function testMakesTheMap(): void {
        $tenant = $this->createTenant('mapa');
        $other = $this->createTenant('outra');

        [$code, $output] = $this->_run(['tenant' => 'mapa', 'relation' => '123', 'source' => $this->_source]);

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('Freguesia Exemplo (admin_level 8).', $output);
        $this->assertMatchesRegularExpression('/Mapa pronto: \d+ mosaicos \(zoom 15 a 15\), .* 2 troços de 2 ruas com nome\./', $output);
        $firstFile = $this->withTenant($tenant, function (): string {
            $map = StreetMap::current();
            $this->assertSame(123, (int)$map->osm_relation_id);
            $this->assertSame('Freguesia Exemplo', $map->osm_name);
            $this->assertSame($this->_source, $map->tiles_source);
            $this->assertEqualsWithDelta(self::CENTRE[0] - 0.005, (float)$map->min_longitude, 1e-6);
            $config = StreetMap::pageConfig();
            $this->assertNotNull($config);
            $this->assertStringStartsWith('/tenants/' . $map->tenant_id . '/map/', $config['tiles']);
            $this->assertSame([15, 15], [$config['minZoom'], $config['maxZoom']]);
            $this->assertCount(1, $config['boundary']);

            // A few metres north of "Rua da Escola": that one, not the motorway nor the far street.
            $this->assertSame('Rua da Escola', StreetMap::nearestStreet($this->_streetLatitude + 0.0001, self::CENTRE[0]));
            $this->assertNull(StreetMap::nearestStreet($this->_streetLatitude + 0.01, self::CENTRE[0]), 'Over 150 m.');
            $this->assertTrue(StreetMap::contains(self::CENTRE[1], self::CENTRE[0]));
            $this->assertFalse(StreetMap::contains(self::CENTRE[1] + 0.006, self::CENTRE[0]));

            return StreetMap::absolutePath((string)$map->tiles_path);
        });
        $this->assertFileExists($firstFile);
        $this->withTenant($other, function () {
            $this->assertNull(StreetMap::current());
            $this->assertNull(StreetMap::pageConfig());
            $this->assertNull(StreetMap::nearestStreet($this->_streetLatitude, self::CENTRE[0]));
            $this->assertNull(StreetMap::contains(self::CENTRE[1], self::CENTRE[0]));
        });

        // Again, without --relation: the one kept; a new file replaces the old one.
        [$code, $output] = $this->_run(['tenant' => 'mapa', 'source' => $this->_source]);
        $this->assertSame(0, $code, $output);
        $this->assertFileDoesNotExist($firstFile);
        $this->withTenant($tenant, function () {
            $this->assertSame(1, TableRegistry::get('Streets.TenantMaps')->find()->count());
            $this->assertSame(2, TableRegistry::get('Streets.StreetLines')->find()->count());
            $this->assertFileExists(StreetMap::absolutePath((string)StreetMap::current()->tiles_path));
        });
    }

/**
 * Without a relation, with a source that does not exist or with a relation
 * that is not a boundary, nothing changes.
 *
 * @return void
 */
    public function testRefusesWhatCannotBeMapped(): void {
        $tenant = $this->createTenant('mapa');

        [$code, $output] = $this->_run(['tenant' => 'mapa', 'source' => $this->_source]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('Indique --relation', $output);

        [$code, $output] = $this->_run(['tenant' => 'mapa', 'relation' => '12a']);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('só algarismos', $output);

        [$code, $output] = $this->_run(['tenant' => 'mapa', 'relation' => '123', 'source' => $this->_source . '-em-falta']);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('Não encontrei', $output);

        [$code, $output] = $this->_run(['tenant' => 'mapa', 'relation' => '999', 'source' => $this->_source]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('não é um limite administrativo', $output);

        $this->assertNull($this->withTenant($tenant, fn () => StreetMap::current()));
        $this->assertSame([], glob(StreetMap::absolutePath('tenants') . DS . $tenant->id . DS . StreetMap::TILES_FOLDER . DS . '*.pmtiles') ?: []);
    }

/**
 * Runs the command with a fake OpenStreetMap API: relation 123 is a square
 * around the centre, in two ways (one of them backwards); any other is a
 * road, not a boundary.
 *
 * @param array<string, string> $options Options.
 * @return array{0: int|null, 1: string} Exit code, and the output and errors.
 */
    private function _run(array $options): array {
        $command = new class extends FreguesiaMap {

/**
 * Fake API.
 *
 * @return \App\Core\Streets\Map\OsmClient
 */
            protected function osm(): OsmClient {
                return new class extends OsmClient {

/**
 * Fake answer.
 *
 * @param string $url URL.
 * @return string
 * @throws \RuntimeException Unexpected URL.
 */
                    protected function fetch(string $url): string {
                        if (!preg_match('#/relation/(\d+)/full\.json$#', $url, $match)) {
                            throw new RuntimeException('Unexpected ' . $url);
                        }
                        [$longitude, $latitude] = [-8.0, 40.0];
                        $nodes = [
                            1 => [$longitude - 0.005, $latitude - 0.005],
                            2 => [$longitude + 0.005, $latitude - 0.005],
                            3 => [$longitude + 0.005, $latitude + 0.005],
                            4 => [$longitude - 0.005, $latitude + 0.005],
                        ];
                        $elements = [];
                        foreach ($nodes as $id => [$lon, $lat]) {
                            $elements[] = ['type' => 'node', 'id' => $id, 'lat' => $lat, 'lon' => $lon];
                        }
                        $elements[] = ['type' => 'way', 'id' => 10, 'nodes' => [1, 2, 3]];
                        $elements[] = ['type' => 'way', 'id' => 11, 'nodes' => [1, 4, 3]];
                        $tags = $match[1] === '123'
                            ? ['boundary' => 'administrative', 'admin_level' => '8', 'name' => 'Freguesia Exemplo']
                            : ['highway' => 'residential', 'name' => 'Rua'];
                        $elements[] = ['type' => 'relation', 'id' => (int)$match[1], 'tags' => $tags, 'members' => [
                            ['type' => 'way', 'ref' => 10, 'role' => 'outer'],
                            ['type' => 'way', 'ref' => 11, 'role' => 'outer'],
                            ['type' => 'node', 'ref' => 1, 'role' => 'admin_centre'],
                        ]];

                        return (string)json_encode(['elements' => $elements]);
                    }

                };
            }

        };
        $file = (string)tempnam(sys_get_temp_dir(), 'out');
        $code = $command->execute(new Arguments([], $options, []), new Io(new Output($file), new Output($file)));
        $output = (string)file_get_contents($file);
        unlink($file);

        return [$code, $output];
    }

}
