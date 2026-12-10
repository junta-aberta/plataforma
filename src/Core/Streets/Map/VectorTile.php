<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Map;

use RuntimeException;

/**
 * Reads the lines of a layer of a vector tile (Mapbox Vector Tile 2.1,
 * https://github.com/mapbox/vector-tile-spec): the streets of the freguesia
 * come from the "roads" layer of the map's own tiles, so the street suggested
 * for a pin is the one the map shows.
 */
class VectorTile {

/**
 * Lines of a layer, in longitude and latitude.
 *
 * @param string $bytes Tile (not compressed).
 * @param string $layerName Layer.
 * @param int $zoom Zoom of the tile.
 * @param int $x Column.
 * @param int $y Row.
 * @return array<int, array{id: int, properties: array<string, mixed>, lines: array<int, array<int, array{0: float, 1: float}>>}>
 */
    public static function lines(string $bytes, string $layerName, int $zoom, int $x, int $y): array {
        $features = [];
        foreach (self::_fields($bytes) as [$field, $layerBytes]) {
            if ($field !== 3) {
                continue;
            }
            $name = '';
            $extent = 4096;
            $keys = [];
            $values = [];
            $rawFeatures = [];
            foreach (self::_fields((string)$layerBytes) as [$layerField, $value]) {
                match ($layerField) {
                    1 => $name = (string)$value,
                    2 => $rawFeatures[] = (string)$value,
                    3 => $keys[] = (string)$value,
                    4 => $values[] = self::_value((string)$value),
                    5 => $extent = (int)$value,
                    default => null,
                };
            }
            if ($name !== $layerName) {
                continue;
            }
            foreach ($rawFeatures as $featureBytes) {
                $feature = self::_feature($featureBytes, $keys, $values, $extent, $zoom, $x, $y);
                if ($feature !== null) {
                    $features[] = $feature;
                }
            }
        }

        return $features;
    }

/**
 * A line feature, or null for points and polygons.
 *
 * @param string $bytes Feature.
 * @param array<int, string> $keys Keys of the layer.
 * @param array<int, mixed> $values Values of the layer.
 * @param int $extent Extent of the layer.
 * @param int $zoom Zoom.
 * @param int $x Column.
 * @param int $y Row.
 * @return array{id: int, properties: array<string, mixed>, lines: array}|null
 */
    private static function _feature(string $bytes, array $keys, array $values, int $extent, int $zoom, int $x, int $y): ?array {
        $id = 0;
        $type = 0;
        $tags = [];
        $geometry = [];
        foreach (self::_fields($bytes) as [$field, $value]) {
            match ($field) {
                1 => $id = (int)$value,
                2 => $tags = self::_packed((string)$value),
                3 => $type = (int)$value,
                4 => $geometry = self::_packed((string)$value),
                default => null,
            };
        }
        if ($type !== 2) {
            return null;
        }
        $properties = [];
        for ($index = 0; $index + 1 < count($tags); $index += 2) {
            if (isset($keys[$tags[$index]]) && array_key_exists($tags[$index + 1], $values)) {
                $properties[$keys[$tags[$index]]] = $values[$tags[$index + 1]];
            }
        }

        $size = 1 << $zoom;
        $toLngLat = function (int $tileX, int $tileY) use ($size, $extent, $x, $y): array {
            $longitude = ($x + $tileX / $extent) / $size * 360 - 180;
            $latitude = rad2deg(atan(sinh(M_PI * (1 - 2 * ($y + $tileY / $extent) / $size))));

            return [round($longitude, 7), round($latitude, 7)];
        };
        $lines = [];
        $line = [];
        $cursorX = 0;
        $cursorY = 0;
        $position = 0;
        while ($position < count($geometry)) {
            $command = $geometry[$position] & 0x7;
            $count = $geometry[$position] >> 3;
            $position++;
            if ($command === 7) {
                continue;
            }
            for ($repeat = 0; $repeat < $count && $position + 1 < count($geometry); $repeat++) {
                $cursorX += self::_zigzag($geometry[$position]);
                $cursorY += self::_zigzag($geometry[$position + 1]);
                $position += 2;
                if ($command === 1 && $line !== []) {
                    $lines[] = $line;
                    $line = [];
                }
                $line[] = $toLngLat($cursorX, $cursorY);
            }
        }
        if ($line !== []) {
            $lines[] = $line;
        }

        return ['id' => $id, 'properties' => $properties, 'lines' => array_values(array_filter($lines, fn (array $points): bool => count($points) >= 2))];
    }

/**
 * Value of a layer (string, number or boolean).
 *
 * @param string $bytes Value message.
 * @return mixed
 */
    private static function _value(string $bytes): mixed {
        foreach (self::_fields($bytes) as [$field, $value]) {
            return match ($field) {
                1 => (string)$value,
                2 => unpack('g', (string)$value)[1],
                3 => unpack('e', (string)$value)[1],
                4, 5 => (int)$value,
                6 => self::_zigzag((int)$value),
                7 => (bool)$value,
                default => null,
            };
        }

        return null;
    }

/**
 * Fields of a protobuf message: [number, value], with varints as integers,
 * length-delimited fields as bytes and fixed fields as their raw bytes.
 *
 * @param string $bytes Message.
 * @return array<int, array{0: int, 1: int|string}>
 * @throws \RuntimeException Corrupt message.
 */
    private static function _fields(string $bytes): array {
        $fields = [];
        $position = 0;
        $length = strlen($bytes);
        while ($position < $length) {
            $key = self::_varint($bytes, $position);
            $field = $key >> 3;
            switch ($key & 0x7) {
                case 0:
                    $fields[] = [$field, self::_varint($bytes, $position)];
                    break;
                case 1:
                    $fields[] = [$field, substr($bytes, $position, 8)];
                    $position += 8;
                    break;
                case 2:
                    $size = self::_varint($bytes, $position);
                    $fields[] = [$field, substr($bytes, $position, $size)];
                    $position += $size;
                    break;
                case 5:
                    $fields[] = [$field, substr($bytes, $position, 4)];
                    $position += 4;
                    break;
                default:
                    throw new RuntimeException('Corrupt vector tile.');
            }
        }

        return $fields;
    }

/**
 * Packed varints.
 *
 * @param string $bytes Bytes.
 * @return array<int, int>
 */
    private static function _packed(string $bytes): array {
        $numbers = [];
        $position = 0;
        while ($position < strlen($bytes)) {
            $numbers[] = self::_varint($bytes, $position);
        }

        return $numbers;
    }

/**
 * Reads a varint.
 *
 * @param string $bytes Bytes.
 * @param int $position Position, moved past the varint.
 * @return int
 * @throws \RuntimeException Truncated.
 */
    private static function _varint(string $bytes, int &$position): int {
        $value = 0;
        $shift = 0;
        while (true) {
            if ($position >= strlen($bytes)) {
                throw new RuntimeException('Corrupt vector tile.');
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
 * Decodes a zigzag integer.
 *
 * @param int $value Encoded.
 * @return int
 */
    private static function _zigzag(int $value): int {
        return ($value >> 1) ^ -($value & 1);
    }

}
