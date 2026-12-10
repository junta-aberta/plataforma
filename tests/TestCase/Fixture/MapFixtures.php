<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture;

use App\Core\Streets\Map\Pmtiles;

/**
 * Synthetic map files for the tests (no real place): vector tiles with a
 * roads layer, and PMTiles archives made of them, as the Protomaps builds are.
 */
class MapFixtures {

/**
 * A vector tile (MVT) with one layer of lines and points.
 *
 * @param string $layer Layer name.
 * @param array<int, array{properties: array<string, string>, points: array<int, array{0: int, 1: int}>}> $features Lines (two or more points) or points (one), in tile coordinates.
 * @param int $extent Extent of the layer.
 * @return string
 */
    public static function vectorTile(string $layer, array $features, int $extent = 4096): string {
        $keys = [];
        $values = [];
        $featureBytes = '';
        foreach ($features as $index => $feature) {
            $tags = [];
            foreach ($feature['properties'] as $key => $value) {
                $keys[$key] ??= count($keys);
                $values[$value] ??= count($values);
                $tags[] = $keys[$key];
                $tags[] = $values[$value];
            }
            $points = $feature['points'];
            $geometry = [self::_command(1, 1), self::_zigzag($points[0][0]), self::_zigzag($points[0][1])];
            if (count($points) > 1) {
                $geometry[] = self::_command(2, count($points) - 1);
                for ($point = 1; $point < count($points); $point++) {
                    $geometry[] = self::_zigzag($points[$point][0] - $points[$point - 1][0]);
                    $geometry[] = self::_zigzag($points[$point][1] - $points[$point - 1][1]);
                }
            }
            $message = self::_field(1, $index + 1)
                . self::_bytes(2, implode('', array_map([self::class, '_varint'], $tags)))
                . self::_field(3, count($points) > 1 ? 2 : 1)
                . self::_bytes(4, implode('', array_map([self::class, '_varint'], $geometry)));
            $featureBytes .= self::_bytes(2, $message);
        }
        $layerBytes = self::_field(15, 2) . self::_bytes(1, $layer) . $featureBytes;
        foreach (array_keys($keys) as $key) {
            $layerBytes .= self::_bytes(3, (string)$key);
        }
        foreach (array_keys($values) as $value) {
            $layerBytes .= self::_bytes(4, self::_bytes(1, (string)$value));
        }
        $layerBytes .= self::_field(5, $extent);

        return self::_bytes(3, $layerBytes);
    }

/**
 * A PMTiles archive (gzip directories) with the given tiles.
 *
 * @param array<string, string> $tiles "z/x/y" => content (as stored).
 * @param int $tileCompression Compression of the contents.
 * @param bool $inLeaf Put the entries in a leaf directory.
 * @return string
 */
    public static function pmtiles(array $tiles, int $tileCompression = Pmtiles::COMPRESSION_GZIP, bool $inLeaf = false): string {
        $byId = [];
        $zooms = [];
        foreach ($tiles as $key => $content) {
            [$zoom, $x, $y] = array_map('intval', explode('/', $key));
            $byId[Pmtiles::tileId($zoom, $x, $y)] = $content;
            $zooms[] = $zoom;
        }
        ksort($byId);
        $data = '';
        $entries = [];
        foreach ($byId as $tileId => $content) {
            $entries[] = ['tile_id' => $tileId, 'offset' => strlen($data), 'length' => strlen($content), 'run_length' => 1];
            $data .= $content;
        }
        $leaves = '';
        if ($inLeaf) {
            $leaves = gzencode(Pmtiles::encodeDirectory($entries));
            $root = gzencode(Pmtiles::encodeDirectory([['tile_id' => $entries[0]['tile_id'], 'offset' => 0, 'length' => strlen($leaves), 'run_length' => 0]]));
        } else {
            $root = gzencode(Pmtiles::encodeDirectory($entries));
        }
        $metadata = gzencode('{"vector_layers":[{"id":"roads"}],"attribution":"test"}');
        $rootOffset = Pmtiles::HEADER_BYTES;
        $metadataOffset = $rootOffset + strlen($root);
        $leafOffset = $metadataOffset + strlen($metadata);
        $dataOffset = $leafOffset + strlen($leaves);
        $header = [
            'root_offset' => $rootOffset,
            'root_length' => strlen($root),
            'metadata_offset' => $metadataOffset,
            'metadata_length' => strlen($metadata),
            'leaf_offset' => $leafOffset,
            'leaf_length' => strlen($leaves),
            'data_offset' => $dataOffset,
            'data_length' => strlen($data),
            'addressed_tiles' => count($entries),
            'tile_entries' => count($entries),
            'tile_contents' => count($entries),
            'clustered' => 1,
            'internal_compression' => Pmtiles::COMPRESSION_GZIP,
            'tile_compression' => $tileCompression,
            'tile_type' => 1,
            'min_zoom' => min($zooms),
            'max_zoom' => max($zooms),
            'min_lon_e7' => -1800000000,
            'min_lat_e7' => -850000000,
            'max_lon_e7' => 1800000000,
            'max_lat_e7' => 850000000,
            'center_zoom' => 0,
            'center_lon_e7' => 0,
            'center_lat_e7' => 0,
        ];

        return Pmtiles::encodeHeader($header) . $root . $metadata . $leaves . $data;
    }

/**
 * Geometry command integer.
 *
 * @param int $command 1 MoveTo, 2 LineTo.
 * @param int $count Repetitions.
 * @return int
 */
    private static function _command(int $command, int $count): int {
        return ($command & 0x7) | ($count << 3);
    }

/**
 * Zigzag encoding.
 *
 * @param int $value Value.
 * @return int
 */
    private static function _zigzag(int $value): int {
        return ($value << 1) ^ ($value >> 63);
    }

/**
 * Varint field.
 *
 * @param int $number Field number.
 * @param int $value Value.
 * @return string
 */
    private static function _field(int $number, int $value): string {
        return self::_varint($number << 3) . self::_varint($value);
    }

/**
 * Length-delimited field.
 *
 * @param int $number Field number.
 * @param string $bytes Bytes.
 * @return string
 */
    private static function _bytes(int $number, string $bytes): string {
        return self::_varint(($number << 3) | 2) . self::_varint(strlen($bytes)) . $bytes;
    }

/**
 * Varint.
 *
 * @param int $value Value (not negative).
 * @return string
 */
    private static function _varint(int $value): string {
        $bytes = '';
        while ($value >= 0x80) {
            $bytes .= chr(($value & 0x7F) | 0x80);
            $value >>= 7;
        }

        return $bytes . chr($value);
    }

}
