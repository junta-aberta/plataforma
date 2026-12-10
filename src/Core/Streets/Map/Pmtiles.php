<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Map;

use RuntimeException;

/**
 * The PMTiles v3 format (https://github.com/protomaps/PMTiles/blob/main/spec/v3/spec.md):
 * a single file of map tiles read with HTTP ranges, so that a plain static
 * file server serves the map. Here: the tile ids (Hilbert curve), the header,
 * the directories (varints) and the compression of the directories.
 */
class Pmtiles {

/**
 * Size of the header.
 *
 * @var int
 */
    public const HEADER_BYTES = 127;

/**
 * The header and the root directory must fit in the first bytes, read at once.
 *
 * @var int
 */
    public const ROOT_BYTES = 16384;

/**
 * Compression: none.
 *
 * @var int
 */
    public const COMPRESSION_NONE = 1;

/**
 * Compression: gzip.
 *
 * @var int
 */
    public const COMPRESSION_GZIP = 2;

/**
 * Id of a tile: the tiles of the lower zooms come first, then the position on
 * the Hilbert curve of its zoom.
 *
 * @param int $zoom Zoom (0 to 26).
 * @param int $x Column.
 * @param int $y Row.
 * @return int
 * @throws \RuntimeException Invalid tile.
 */
    public static function tileId(int $zoom, int $x, int $y): int {
        $size = 1 << $zoom;
        if ($zoom < 0 || $zoom > 26 || $x < 0 || $y < 0 || $x >= $size || $y >= $size) {
            throw new RuntimeException(sprintf('Invalid tile %d/%d/%d.', $zoom, $x, $y));
        }
        $before = intdiv((1 << (2 * $zoom)) - 1, 3);
        $position = 0;
        for ($step = $size >> 1; $step > 0; $step >>= 1) {
            $rx = ($x & $step) > 0 ? 1 : 0;
            $ry = ($y & $step) > 0 ? 1 : 0;
            $position += $step * $step * ((3 * $rx) ^ $ry);
            if ($ry === 0) {
                if ($rx === 1) {
                    $x = $step - 1 - $x;
                    $y = $step - 1 - $y;
                }
                [$x, $y] = [$y, $x];
            }
        }

        return $before + $position;
    }

/**
 * Column and row of the tile that contains a point.
 *
 * @param float $longitude Longitude.
 * @param float $latitude Latitude.
 * @param int $zoom Zoom.
 * @return array{0: int, 1: int}
 */
    public static function tileAt(float $longitude, float $latitude, int $zoom): array {
        $size = 1 << $zoom;
        $latitude = max(-85.0511, min(85.0511, $latitude));
        $radians = deg2rad($latitude);
        $x = (int)floor(($longitude + 180) / 360 * $size);
        $y = (int)floor((1 - log(tan($radians) + 1 / cos($radians)) / M_PI) / 2 * $size);

        return [max(0, min($size - 1, $x)), max(0, min($size - 1, $y))];
    }

/**
 * Reads the header.
 *
 * @param string $bytes At least the first 127 bytes of the file.
 * @return array<string, int>
 * @throws \RuntimeException Not a PMTiles v3 file.
 */
    public static function decodeHeader(string $bytes): array {
        if (strlen($bytes) < self::HEADER_BYTES || substr($bytes, 0, 7) !== 'PMTiles' || ord($bytes[7]) !== 3) {
            throw new RuntimeException('Not a PMTiles v3 file.');
        }
        $u64 = fn (int $at): int => unpack('P', substr($bytes, $at, 8))[1];
        $i32 = fn (int $at): int => unpack('l', pack('L', unpack('V', substr($bytes, $at, 4))[1]))[1];

        return [
            'root_offset' => $u64(8),
            'root_length' => $u64(16),
            'metadata_offset' => $u64(24),
            'metadata_length' => $u64(32),
            'leaf_offset' => $u64(40),
            'leaf_length' => $u64(48),
            'data_offset' => $u64(56),
            'data_length' => $u64(64),
            'addressed_tiles' => $u64(72),
            'tile_entries' => $u64(80),
            'tile_contents' => $u64(88),
            'clustered' => ord($bytes[96]),
            'internal_compression' => ord($bytes[97]),
            'tile_compression' => ord($bytes[98]),
            'tile_type' => ord($bytes[99]),
            'min_zoom' => ord($bytes[100]),
            'max_zoom' => ord($bytes[101]),
            'min_lon_e7' => $i32(102),
            'min_lat_e7' => $i32(106),
            'max_lon_e7' => $i32(110),
            'max_lat_e7' => $i32(114),
            'center_zoom' => ord($bytes[118]),
            'center_lon_e7' => $i32(119),
            'center_lat_e7' => $i32(123),
        ];
    }

/**
 * Writes the header.
 *
 * @param array<string, int> $header The keys of decodeHeader().
 * @return string 127 bytes.
 */
    public static function encodeHeader(array $header): string {
        $bytes = 'PMTiles' . chr(3);
        foreach (['root_offset', 'root_length', 'metadata_offset', 'metadata_length', 'leaf_offset', 'leaf_length', 'data_offset', 'data_length', 'addressed_tiles', 'tile_entries', 'tile_contents'] as $key) {
            $bytes .= pack('P', $header[$key]);
        }
        foreach (['clustered', 'internal_compression', 'tile_compression', 'tile_type', 'min_zoom', 'max_zoom'] as $key) {
            $bytes .= chr($header[$key]);
        }
        foreach (['min_lon_e7', 'min_lat_e7', 'max_lon_e7', 'max_lat_e7'] as $key) {
            $bytes .= pack('V', $header[$key] & 0xFFFFFFFF);
        }
        $bytes .= chr($header['center_zoom']);
        $bytes .= pack('V', $header['center_lon_e7'] & 0xFFFFFFFF) . pack('V', $header['center_lat_e7'] & 0xFFFFFFFF);

        return $bytes;
    }

/**
 * Reads a directory (already decompressed).
 *
 * @param string $bytes Directory.
 * @return array<int, array{tile_id: int, offset: int, length: int, run_length: int}> By tile id.
 */
    public static function decodeDirectory(string $bytes): array {
        $position = 0;
        $count = self::_readVarint($bytes, $position);
        $entries = [];
        $tileId = 0;
        for ($index = 0; $index < $count; $index++) {
            $tileId += self::_readVarint($bytes, $position);
            $entries[$index] = ['tile_id' => $tileId, 'offset' => 0, 'length' => 0, 'run_length' => 0];
        }
        for ($index = 0; $index < $count; $index++) {
            $entries[$index]['run_length'] = self::_readVarint($bytes, $position);
        }
        for ($index = 0; $index < $count; $index++) {
            $entries[$index]['length'] = self::_readVarint($bytes, $position);
        }
        for ($index = 0; $index < $count; $index++) {
            $offset = self::_readVarint($bytes, $position);
            // 0: right after the previous entry.
            $entries[$index]['offset'] = $offset === 0 && $index > 0
                ? $entries[$index - 1]['offset'] + $entries[$index - 1]['length']
                : $offset - 1;
        }

        return $entries;
    }

/**
 * Writes a directory (not compressed).
 *
 * @param array<int, array{tile_id: int, offset: int, length: int, run_length: int}> $entries By tile id.
 * @return string
 */
    public static function encodeDirectory(array $entries): string {
        $entries = array_values($entries);
        $bytes = self::_varint(count($entries));
        $previous = 0;
        foreach ($entries as $entry) {
            $bytes .= self::_varint($entry['tile_id'] - $previous);
            $previous = $entry['tile_id'];
        }
        foreach ($entries as $entry) {
            $bytes .= self::_varint($entry['run_length']);
        }
        foreach ($entries as $entry) {
            $bytes .= self::_varint($entry['length']);
        }
        foreach ($entries as $index => $entry) {
            $follows = $index > 0 && $entry['offset'] === $entries[$index - 1]['offset'] + $entries[$index - 1]['length'];
            $bytes .= self::_varint($follows ? 0 : $entry['offset'] + 1);
        }

        return $bytes;
    }

/**
 * Decompresses a directory or the metadata.
 *
 * @param string $bytes Compressed bytes.
 * @param int $compression COMPRESSION_*.
 * @return string
 * @throws \RuntimeException Compression not supported, or corrupt data.
 */
    public static function decompress(string $bytes, int $compression): string {
        if ($compression === self::COMPRESSION_NONE) {
            return $bytes;
        }
        if ($compression !== self::COMPRESSION_GZIP) {
            throw new RuntimeException(sprintf('PMTiles compression %d is not supported (only gzip).', $compression));
        }
        $plain = gzdecode($bytes);
        if ($plain === false) {
            throw new RuntimeException('Corrupt PMTiles directory.');
        }

        return $plain;
    }

/**
 * Finds the entry of a tile in a directory.
 *
 * @param array<int, array{tile_id: int, offset: int, length: int, run_length: int}> $entries Directory.
 * @param int $tileId Tile id.
 * @return array{tile_id: int, offset: int, length: int, run_length: int}|null The tile's entry, a leaf directory that may hold it (run_length 0), or null.
 */
    public static function findEntry(array $entries, int $tileId): ?array {
        $low = 0;
        $high = count($entries) - 1;
        $found = null;
        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);
            if ($entries[$middle]['tile_id'] <= $tileId) {
                $found = $middle;
                $low = $middle + 1;
            } else {
                $high = $middle - 1;
            }
        }
        if ($found === null) {
            return null;
        }
        $entry = $entries[$found];
        if ($entry['run_length'] === 0 || $tileId < $entry['tile_id'] + $entry['run_length']) {
            return $entry;
        }

        return null;
    }

/**
 * Reads an unsigned varint (LEB128).
 *
 * @param string $bytes Bytes.
 * @param int $position Position, moved past the varint.
 * @return int
 * @throws \RuntimeException Truncated directory.
 */
    private static function _readVarint(string $bytes, int &$position): int {
        $value = 0;
        $shift = 0;
        while (true) {
            if ($position >= strlen($bytes)) {
                throw new RuntimeException('Truncated PMTiles directory.');
            }
            $byte = ord($bytes[$position++]);
            $value |= ($byte & 0x7F) << $shift;
            if ($byte < 0x80) {
                return $value;
            }
            $shift += 7;
        }
    }

/**
 * Writes an unsigned varint (LEB128).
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
