<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets;

use App\Core\Files\FileStorage;
use App\Core\Streets\Map\Geometry;
use App\Core\Streets\Map\Pmtiles;
use App\Core\Streets\Map\VectorTile;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Map of the freguesia, for the other modules (the issue form): the boundary
 * (from OpenStreetMap), the extract of the map tiles in
 * public/tenants/<id>/map/, served by the installation, and the lines of the
 * streets, read from those tiles. Made once by `php bin/nata.php
 * freguesia_map`; without it, nothing changes: the pages show no map.
 *
 * The street nearest to a point is computed here, from the lines: no request
 * to a third-party geocoder.
 */
class StreetMap {

/**
 * Folder of the map tiles, inside the tenant's public folder.
 *
 * @var string
 */
    public const TILES_FOLDER = 'map';

/**
 * Layer of the tiles with the streets (Protomaps basemap).
 *
 * @var string
 */
    public const ROADS_LAYER = 'roads';

/**
 * Kinds of roads that are not streets of a freguesia (motorways).
 *
 * @var array<int, string>
 */
    public const EXCLUDED_ROAD_KINDS = ['highway'];

/**
 * The map row of the current tenant, or null.
 *
 * @return \Nata\ORM\Entity|null
 */
    public static function current(): ?Entity {
        return TableRegistry::get('Streets.TenantMaps')->find()->first();
    }

/**
 * What the page's map needs (public/js/issue-map.js), or null when the
 * freguesia has no map.
 *
 * @return array{tiles: string, bounds: array, boundary: array, minZoom: int, maxZoom: int}|null
 */
    public static function pageConfig(): ?array {
        $map = self::current();
        if ($map === null || !is_file(self::absolutePath((string)$map->tiles_path))) {
            return null;
        }

        return [
            'tiles' => '/' . $map->tiles_path,
            'bounds' => [(float)$map->min_longitude, (float)$map->min_latitude, (float)$map->max_longitude, (float)$map->max_latitude],
            'boundary' => self::json($map->boundary),
            'minZoom' => (int)$map->tiles_min_zoom,
            'maxZoom' => (int)$map->tiles_max_zoom,
        ];
    }

/**
 * Name of the street nearest to a point, within Map.nearestStreetMetres.
 *
 * @param float $latitude Latitude.
 * @param float $longitude Longitude.
 * @return string|null
 */
    public static function nearestStreet(float $latitude, float $longitude): ?string {
        $maxMetres = (float)Configure::read('Map.nearestStreetMetres');
        $latitudeMargin = $maxMetres / Geometry::METRES_PER_DEGREE;
        $longitudeMargin = $maxMetres / (cos(deg2rad($latitude)) * Geometry::METRES_PER_DEGREE);
        $best = null;
        $bestMetres = $maxMetres;
        foreach (TableRegistry::get('Streets.StreetLines')->near($latitude, $longitude, $latitudeMargin, $longitudeMargin) as $line) {
            $metres = Geometry::distanceToLine([$longitude, $latitude], self::json($line->points));
            if ($metres <= $bestMetres) {
                $best = (string)$line->name;
                $bestMetres = $metres;
            }
        }

        return $best;
    }

/**
 * Whether a point is inside the freguesia, or null without a map.
 *
 * @param float $latitude Latitude.
 * @param float $longitude Longitude.
 * @return bool|null
 */
    public static function contains(float $latitude, float $longitude): ?bool {
        $map = self::current();
        if ($map === null) {
            return null;
        }

        return Geometry::inRings([$longitude, $latitude], self::json($map->boundary));
    }

/**
 * Simplified boundary (Map.boundaryToleranceMetres) and its bounding box.
 *
 * @param array<int, array<int, array{0: float, 1: float}>> $rings Rings from OpenStreetMap.
 * @return array{rings: array, bounds: array{0: float, 1: float, 2: float, 3: float}}
 */
    public static function boundary(array $rings): array {
        $tolerance = (float)Configure::read('Map.boundaryToleranceMetres');
        $rings = array_map(fn (array $ring): array => Geometry::simplify($ring, $tolerance), $rings);

        return ['rings' => $rings, 'bounds' => Geometry::bounds($rings)];
    }

/**
 * Named streets in vector tiles of the Protomaps basemap (the roads layer),
 * without the motorways.
 *
 * @param array<int, array{x: int, y: int, bytes: string}> $tiles Tiles of one zoom.
 * @param int $zoom Zoom.
 * @param int $compression Compression of the tiles (Pmtiles::COMPRESSION_*).
 * @return array<int, array{name: string, points: array<int, array{0: float, 1: float}>}>
 * @throws \RuntimeException Compression not supported.
 */
    public static function streetsFromTiles(array $tiles, int $zoom, int $compression): array {
        $streets = [];
        foreach ($tiles as $tile) {
            $bytes = Pmtiles::decompress($tile['bytes'], $compression);
            foreach (VectorTile::lines($bytes, self::ROADS_LAYER, $zoom, $tile['x'], $tile['y']) as $feature) {
                $name = trim((string)($feature['properties']['name'] ?? ''));
                if ($name === '' || in_array((string)($feature['properties']['kind'] ?? ''), self::EXCLUDED_ROAD_KINDS, true)) {
                    continue;
                }
                foreach ($feature['lines'] as $points) {
                    $streets[] = ['name' => $name, 'points' => $points];
                }
            }
        }

        return $streets;
    }

/**
 * Replaces the map of the current tenant: the boundary, the tiles and the
 * street lines. The previous tiles file is deleted.
 *
 * @param array{relation_id: int, name: string, rings: array, bounds: array} $boundary From boundary(), with the relation.
 * @param array{path: string, min_zoom: int, max_zoom: int, source: string} $tiles The new extract (newTilesPath()).
 * @param array<int, array{name: string, points: array}> $streets From streetsFromTiles().
 * @return array{lines: int, names: int}
 * @throws \RuntimeException The tiles file is missing.
 */
    public static function replace(array $boundary, array $tiles, array $streets): array {
        if (!is_file(self::absolutePath($tiles['path']))) {
            throw new RuntimeException('The tiles file is missing.');
        }
        $bounds = $boundary['bounds'];
        $values = [
            'osm_relation_id' => (int)$boundary['relation_id'],
            'osm_name' => mb_substr((string)$boundary['name'], 0, 200),
            'boundary' => $boundary['rings'],
            'min_longitude' => round($bounds[0], 6),
            'min_latitude' => round($bounds[1], 6),
            'max_longitude' => round($bounds[2], 6),
            'max_latitude' => round($bounds[3], 6),
            'tiles_path' => $tiles['path'],
            'tiles_min_zoom' => $tiles['min_zoom'],
            'tiles_max_zoom' => $tiles['max_zoom'],
            'tiles_source' => mb_substr($tiles['source'], 0, 255),
            'imported_at' => gmdate('Y-m-d H:i:s'),
        ];
        $map = self::current();
        $previous = $map !== null ? (string)$map->tiles_path : '';
        $names = [];
        // All or nothing: a failure halfway keeps the previous map (and its file).
        ConnectionManager::get((string)Configure::read('Database.config'))->getDoctrineConnection()->transactional(function () use ($map, $values, $streets, &$names): void {
            TableRegistry::get('Streets.TenantMaps')->save($map === null ? $values : ['id' => (int)$map->id] + $values);
            $lines = TableRegistry::get('Streets.StreetLines');
            $lines->deleteAll(['id >' => 0]);
            foreach ($streets as $street) {
                $name = mb_substr((string)$street['name'], 0, 200);
                $lineBounds = Geometry::bounds([$street['points']]);
                $lines->save([
                    'name' => $name,
                    'min_longitude' => round($lineBounds[0], 6),
                    'min_latitude' => round($lineBounds[1], 6),
                    'max_longitude' => round($lineBounds[2], 6),
                    'max_latitude' => round($lineBounds[3], 6),
                    'points' => $street['points'],
                ]);
                $names[$name] = true;
            }
        });

        if ($previous !== '' && $previous !== $tiles['path'] && is_file(self::absolutePath($previous))) {
            unlink(self::absolutePath($previous));
        }

        return ['lines' => count($streets), 'names' => count($names)];
    }

/**
 * New path for the tiles of the current tenant, relative to public/ (the
 * folder is created): a new name each time, so that a browser never mixes
 * the ranges of two versions.
 *
 * @return string
 */
    public static function newTilesPath(): string {
        $relative = 'tenants/' . TenantContext::id() . '/' . self::TILES_FOLDER . '/' . FileStorage::uuid() . '.pmtiles';
        $folder = dirname(self::absolutePath($relative));
        if (!is_dir($folder)) {
            mkdir($folder, 0770, true);
        }

        return $relative;
    }

/**
 * Absolute path of a path relative to public/.
 *
 * @param string $relative Relative path ('' gives the public folder itself).
 * @return string
 */
    public static function absolutePath(string $relative): string {
        return FileStorage::publicDir() . str_replace('/', DS, $relative);
    }

/**
 * A JSON column, decoded (the ORM may give the text or the array).
 *
 * @param mixed $value Column value.
 * @return array
 */
    public static function json(mixed $value): array {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string)$value, true);

        return is_array($decoded) ? $decoded : [];
    }

}
