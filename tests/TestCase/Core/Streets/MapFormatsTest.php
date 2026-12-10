<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Streets;

use App\Core\Streets\Map\Geometry;
use App\Core\Streets\Map\Pmtiles;
use App\Core\Streets\Map\PmtilesExtract;
use App\Core\Streets\Map\PmtilesSource;
use App\Core\Streets\Map\VectorTile;
use App\Core\Streets\StreetMap;
use PHPUnit\Framework\TestCase;
use TestCase\Fixture\MapFixtures;

/**
 * The map formats read and written by freguesia_map (PMTiles, vector tiles)
 * and the plane geometry of the nearest street, without the database.
 */
class MapFormatsTest extends TestCase {

/**
 * Temporary files of the test.
 *
 * @var array<int, string>
 */
    private array $_files = [];

/**
 * Deletes the temporary files.
 *
 * @return void
 */
    protected function tearDown(): void {
        foreach ($this->_files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        parent::tearDown();
    }

/**
 * The tile ids are the ones of the PMTiles reference library (pmtiles npm, zxyToTileId).
 *
 * @return void
 */
    public function testTileIdsFollowTheHilbertCurve(): void {
        $expected = ['0/0/0' => 0, '1/0/0' => 1, '1/1/0' => 4, '1/0/1' => 2, '1/1/1' => 3, '2/3/1' => 17, '10/489/387' => 518713, '15/15632/12245' => 520203782, '14/7816/6122' => 130050945];
        foreach ($expected as $tile => $tileId) {
            [$zoom, $x, $y] = array_map('intval', explode('/', $tile));
            $this->assertSame($tileId, Pmtiles::tileId($zoom, $x, $y), $tile);
        }
        $this->assertSame([0, 0], Pmtiles::tileAt(-180.0, 85.0, 1));
        $this->assertSame([1, 1], Pmtiles::tileAt(10.0, -10.0, 1));
    }

/**
 * Header and directories survive a write and a read; the offsets that follow
 * the previous entry are written as 0.
 *
 * @return void
 */
    public function testHeaderAndDirectoryRoundTrip(): void {
        $header = Pmtiles::decodeHeader(MapFixtures::pmtiles(['0/0/0' => 'a']));
        $header['min_lon_e7'] = -84123456;
        $header['max_lat_e7'] = 401234567;
        $this->assertSame($header, Pmtiles::decodeHeader(Pmtiles::encodeHeader($header)));

        $entries = [
            ['tile_id' => 5, 'offset' => 0, 'length' => 10, 'run_length' => 1],
            ['tile_id' => 6, 'offset' => 10, 'length' => 4, 'run_length' => 3],
            ['tile_id' => 20, 'offset' => 0, 'length' => 10, 'run_length' => 1],
            ['tile_id' => 30, 'offset' => 100, 'length' => 50, 'run_length' => 0],
        ];
        $this->assertSame($entries, Pmtiles::decodeDirectory(Pmtiles::encodeDirectory($entries)));
        $this->assertSame(6, Pmtiles::findEntry($entries, 8)['tile_id'], 'Inside a run.');
        $this->assertNull(Pmtiles::findEntry($entries, 9), 'After a run.');
        $this->assertNull(Pmtiles::findEntry($entries, 4), 'Before the first.');
        $this->assertSame(30, Pmtiles::findEntry($entries, 99)['tile_id'], 'A leaf may hold any later id.');
    }

/**
 * The extract keeps only the tiles of the area and zooms asked (also through
 * a leaf directory), writes a repeated content once, and gives the tiles of
 * the last zoom.
 *
 * @return void
 */
    public function testExtractCopiesTheTilesOfTheArea(): void {
        foreach ([false, true] as $inLeaf) {
            $bounds = [-8.01, 39.99, -7.99, 40.01];
            $tiles = [];
            foreach ([12, 13] as $zoom) {
                [$west, $north] = Pmtiles::tileAt($bounds[0], $bounds[3], $zoom);
                [$east, $south] = Pmtiles::tileAt($bounds[2], $bounds[1], $zoom);
                for ($x = $west - 1; $x <= $east + 1; $x++) {
                    for ($y = $north - 1; $y <= $south + 1; $y++) {
                        // The tiles inside the area at zoom 12 are all "sea": the same bytes.
                        $inside = $x >= $west && $x <= $east && $y >= $north && $y <= $south;
                        $tiles["$zoom/$x/$y"] = gzencode($zoom === 12 && $inside ? 'sea' : "tile $zoom/$x/$y");
                    }
                }
            }
            $tiles['5/15/12'] = gzencode('a zoom not asked');
            $source = $this->_file(MapFixtures::pmtiles($tiles, Pmtiles::COMPRESSION_GZIP, $inLeaf));
            $target = $this->_file('');

            $written = (new PmtilesExtract(new PmtilesSource($source)))->extract($target, $bounds, 12, 14);

            $this->assertSame(13, $written['max_zoom'], 'Never beyond the source.');
            $reader = new PmtilesSource($target);
            $header = Pmtiles::decodeHeader($reader->read(0, Pmtiles::HEADER_BYTES));
            $this->assertSame([12, 13, -80100000, 400100000], [$header['min_zoom'], $header['max_zoom'], $header['min_lon_e7'], $header['max_lat_e7']]);
            $root = Pmtiles::decodeDirectory(Pmtiles::decompress($reader->read($header['root_offset'], $header['root_length']), $header['internal_compression']));
            $found = [];
            foreach ([12, 13] as $zoom) {
                [$west, $north] = Pmtiles::tileAt($bounds[0], $bounds[3], $zoom);
                [$east, $south] = Pmtiles::tileAt($bounds[2], $bounds[1], $zoom);
                for ($x = $west - 1; $x <= $east + 1; $x++) {
                    for ($y = $north - 1; $y <= $south + 1; $y++) {
                        $entry = Pmtiles::findEntry($root, Pmtiles::tileId($zoom, $x, $y));
                        $inside = $x >= $west && $x <= $east && $y >= $north && $y <= $south;
                        $this->assertSame($inside, $entry !== null && $entry['run_length'] > 0, "$zoom/$x/$y");
                        if ($inside) {
                            $found["$zoom/$x/$y"] = gzdecode($reader->read($header['data_offset'] + $entry['offset'], $entry['length']));
                        }
                    }
                }
            }
            $insideAt12 = count(array_filter(array_keys($found), fn (string $key): bool => str_starts_with($key, '12/')));
            $this->assertSame($written['tiles'], count($found));
            $this->assertSame(count($found) - $insideAt12 + 1, $written['contents'], 'The sea is written once.');
            $this->assertSame(array_fill(0, $insideAt12, 'sea'), array_values(array_filter($found, fn (string $key): bool => str_starts_with($key, '12/'), ARRAY_FILTER_USE_KEY)));
            $this->assertSame('{"vector_layers":[{"id":"roads"}],"attribution":"test"}', gzdecode($reader->read($header['metadata_offset'], $header['metadata_length'])));
            $this->assertCount(count($found) - $insideAt12, $written['last_zoom_tiles']);
            $this->assertStringStartsWith('tile 13/', gzdecode($written['last_zoom_tiles'][0]['bytes']));
        }
    }

/**
 * The lines of a layer, in longitude and latitude; points and other layers
 * are left out.
 *
 * @return void
 */
    public function testVectorTileLines(): void {
        $tile = MapFixtures::vectorTile('roads', [
            ['properties' => ['name' => 'Rua da Escola', 'kind' => 'minor_road'], 'points' => [[0, 0], [4096, 0], [4096, 4096]]],
            ['properties' => ['name' => 'Ponto'], 'points' => [[10, 10]]],
        ]) . MapFixtures::vectorTile('water', [['properties' => ['name' => 'Rio'], 'points' => [[0, 0], [10, 10]]]]);

        $features = VectorTile::lines($tile, 'roads', 1, 1, 0);

        $this->assertCount(1, $features);
        $this->assertSame(['name' => 'Rua da Escola', 'kind' => 'minor_road'], $features[0]['properties']);
        $line = $features[0]['lines'][0];
        $this->assertCount(3, $line);
        $this->assertEqualsWithDelta([0.0, 85.0511288], $line[0], 1e-6, 'Top left of tile 1/1/0.');
        $this->assertEqualsWithDelta([180.0, 85.0511288], $line[1], 1e-6);
        $this->assertEqualsWithDelta([180.0, 0.0], $line[2], 1e-6);
    }

/**
 * The streets of the map's tiles: named, without the motorways.
 *
 * @return void
 */
    public function testStreetsFromTiles(): void {
        $tile = MapFixtures::vectorTile('roads', [
            ['properties' => ['name' => 'Rua da Escola', 'kind' => 'minor_road'], 'points' => [[0, 0], [100, 100]]],
            ['properties' => ['name' => 'Autoestrada', 'kind' => 'highway'], 'points' => [[0, 0], [100, 100]]],
            ['properties' => ['kind' => 'minor_road'], 'points' => [[0, 0], [100, 100]]],
        ]);

        $streets = StreetMap::streetsFromTiles([['x' => 0, 'y' => 0, 'bytes' => gzencode($tile)]], 0, Pmtiles::COMPRESSION_GZIP);

        $this->assertSame(['Rua da Escola'], array_column($streets, 'name'));
    }

/**
 * Distances, inside or outside, rings and simplification.
 *
 * @return void
 */
    public function testGeometry(): void {
        $line = [[-8.0, 40.0], [-8.0, 40.01]];
        $this->assertEqualsWithDelta(0.0, Geometry::distanceToLine([-8.0, 40.005], $line), 0.01);
        $this->assertEqualsWithDelta(85.3, Geometry::distanceToLine([-7.999, 40.005], $line), 1.0, 'A thousandth of a degree of longitude at 40°.');
        $this->assertEqualsWithDelta(111.3, Geometry::distanceToLine([-8.0, 40.011], $line), 1.0, 'Past the end: to the end point.');

        // A square in two ways, one of them backwards, and a way left open.
        $rings = Geometry::rings([
            [[0.0, 0.0], [1.0, 0.0], [1.0, 1.0]],
            [[0.0, 0.0], [0.0, 1.0], [1.0, 1.0]],
            [[5.0, 5.0], [6.0, 5.0], [6.0, 6.0]],
        ]);
        $this->assertCount(2, $rings);
        $this->assertSame([[0.0, 0.0], [1.0, 0.0], [1.0, 1.0], [0.0, 1.0], [0.0, 0.0]], $rings[0]);
        $this->assertSame([5.0, 5.0], end($rings[1]));
        $this->assertTrue(Geometry::inRings([0.5, 0.5], $rings));
        $this->assertTrue(Geometry::inRings([5.9, 5.2], $rings));
        $this->assertFalse(Geometry::inRings([1.5, 0.5], $rings));

        $wobbly = [[-8.0, 40.0], [-8.0, 40.005], [-8.00001, 40.006], [-8.0, 40.01]];
        $this->assertSame([[-8.0, 40.0], [-8.0, 40.01]], Geometry::simplify($wobbly, 5));
        $this->assertCount(4, Geometry::simplify($wobbly, 0.1));
        $this->assertSame([-8.0, 40.0, -7.99, 40.01], Geometry::bounds([[[-8.0, 40.0], [-7.99, 40.01]]]));
    }

/**
 * A temporary file with some content.
 *
 * @param string $content Content.
 * @return string Path.
 */
    private function _file(string $content): string {
        $file = (string)tempnam(sys_get_temp_dir(), 'map');
        file_put_contents($file, $content);
        $this->_files[] = $file;

        return $file;
    }

}
