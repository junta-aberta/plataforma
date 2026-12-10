<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Map;

/**
 * Plane geometry on the scale of a freguesia: points are [longitude, latitude]
 * (WGS84) and distances are measured on a local equirectangular projection
 * around the point of interest (error well under 1% within a few km).
 */
class Geometry {

/**
 * Metres in a degree of latitude.
 *
 * @var float
 */
    public const METRES_PER_DEGREE = 111320.0;

/**
 * Distance in metres from a point to a line.
 *
 * @param array{0: float, 1: float} $point [lng, lat].
 * @param array<int, array{0: float, 1: float}> $line [[lng, lat], ...].
 * @return float
 */
    public static function distanceToLine(array $point, array $line): float {
        $scaleX = cos(deg2rad($point[1])) * self::METRES_PER_DEGREE;
        $project = fn (array $coordinates): array => [($coordinates[0] - $point[0]) * $scaleX, ($coordinates[1] - $point[1]) * self::METRES_PER_DEGREE];
        $points = array_map($project, array_values($line));
        if (count($points) === 1) {
            return hypot($points[0][0], $points[0][1]);
        }
        $best = INF;
        for ($index = 1; $index < count($points); $index++) {
            $best = min($best, self::_distanceToSegment([0.0, 0.0], $points[$index - 1], $points[$index]));
        }

        return $best;
    }

/**
 * Whether a point is inside one of the rings (ray casting).
 *
 * @param array{0: float, 1: float} $point [lng, lat].
 * @param array<int, array<int, array{0: float, 1: float}>> $rings Closed rings.
 * @return bool
 */
    public static function inRings(array $point, array $rings): bool {
        foreach ($rings as $ring) {
            $inside = false;
            $count = count($ring);
            for ($index = 0, $previous = $count - 1; $index < $count; $previous = $index++) {
                [$x1, $y1] = $ring[$index];
                [$x2, $y2] = $ring[$previous];
                if (($y1 > $point[1]) !== ($y2 > $point[1]) && $point[0] < ($x2 - $x1) * ($point[1] - $y1) / ($y2 - $y1) + $x1) {
                    $inside = !$inside;
                }
            }
            if ($inside) {
                return true;
            }
        }

        return false;
    }

/**
 * Joins the ways of a boundary into closed rings (ways that share their end
 * points, in any direction). A way left open is closed on itself.
 *
 * @param array<int, array<int, array{0: float, 1: float}>> $ways Lines.
 * @return array<int, array<int, array{0: float, 1: float}>> Closed rings.
 */
    public static function rings(array $ways): array {
        $ways = array_values(array_filter($ways, fn (array $way): bool => count($way) >= 2));
        $rings = [];
        while ($ways !== []) {
            $ring = array_shift($ways);
            while ($ring[0] !== $ring[count($ring) - 1]) {
                $joined = false;
                foreach ($ways as $index => $way) {
                    $end = $ring[count($ring) - 1];
                    if ($way[0] === $end) {
                        $ring = array_merge($ring, array_slice($way, 1));
                    } elseif ($way[count($way) - 1] === $end) {
                        $ring = array_merge($ring, array_slice(array_reverse($way), 1));
                    } else {
                        continue;
                    }
                    unset($ways[$index]);
                    $joined = true;
                    break;
                }
                if (!$joined) {
                    $ring[] = $ring[0];
                }
            }
            if (count($ring) >= 4) {
                $rings[] = $ring;
            }
        }

        return $rings;
    }

/**
 * Simplifies a line (Douglas-Peucker), keeping its ends.
 *
 * @param array<int, array{0: float, 1: float}> $line [[lng, lat], ...].
 * @param float $toleranceMetres Largest distance of a removed point to the result.
 * @return array<int, array{0: float, 1: float}>
 */
    public static function simplify(array $line, float $toleranceMetres): array {
        $line = array_values($line);
        if (count($line) < 3) {
            return $line;
        }
        $scaleX = cos(deg2rad($line[0][1])) * self::METRES_PER_DEGREE;
        $projected = array_map(fn (array $point): array => [$point[0] * $scaleX, $point[1] * self::METRES_PER_DEGREE], $line);
        $keep = array_fill(0, count($line), false);
        $keep[0] = true;
        $keep[count($line) - 1] = true;
        $stack = [[0, count($line) - 1]];
        while ($stack !== []) {
            [$first, $last] = array_pop($stack);
            $farthest = null;
            $distance = $toleranceMetres;
            for ($index = $first + 1; $index < $last; $index++) {
                $pointDistance = self::_distanceToSegment($projected[$index], $projected[$first], $projected[$last]);
                if ($pointDistance > $distance) {
                    $farthest = $index;
                    $distance = $pointDistance;
                }
            }
            if ($farthest !== null) {
                $keep[$farthest] = true;
                $stack[] = [$first, $farthest];
                $stack[] = [$farthest, $last];
            }
        }

        return array_values(array_filter($line, fn (int $index): bool => $keep[$index], ARRAY_FILTER_USE_KEY));
    }

/**
 * Bounding box of lines.
 *
 * @param array<int, array<int, array{0: float, 1: float}>> $lines Lines.
 * @return array{0: float, 1: float, 2: float, 3: float} West, south, east, north.
 */
    public static function bounds(array $lines): array {
        $bounds = [INF, INF, -INF, -INF];
        foreach ($lines as $line) {
            foreach ($line as [$longitude, $latitude]) {
                $bounds = [min($bounds[0], $longitude), min($bounds[1], $latitude), max($bounds[2], $longitude), max($bounds[3], $latitude)];
            }
        }

        return $bounds;
    }

/**
 * A bounding box grown by a margin.
 *
 * @param array{0: float, 1: float, 2: float, 3: float} $bounds West, south, east, north.
 * @param float $metres Margin.
 * @return array{0: float, 1: float, 2: float, 3: float}
 */
    public static function grow(array $bounds, float $metres): array {
        $latitudeMargin = $metres / self::METRES_PER_DEGREE;
        $longitudeMargin = $metres / (cos(deg2rad(($bounds[1] + $bounds[3]) / 2)) * self::METRES_PER_DEGREE);

        return [$bounds[0] - $longitudeMargin, $bounds[1] - $latitudeMargin, $bounds[2] + $longitudeMargin, $bounds[3] + $latitudeMargin];
    }

/**
 * Distance from a point to a segment, in the plane.
 *
 * @param array{0: float, 1: float} $point Point.
 * @param array{0: float, 1: float} $start Start of the segment.
 * @param array{0: float, 1: float} $end End of the segment.
 * @return float
 */
    private static function _distanceToSegment(array $point, array $start, array $end): float {
        $deltaX = $end[0] - $start[0];
        $deltaY = $end[1] - $start[1];
        $lengthSquared = $deltaX * $deltaX + $deltaY * $deltaY;
        $position = $lengthSquared > 0 ? (($point[0] - $start[0]) * $deltaX + ($point[1] - $start[1]) * $deltaY) / $lengthSquared : 0;
        $position = max(0, min(1, $position));

        return hypot($point[0] - ($start[0] + $position * $deltaX), $point[1] - ($start[1] + $position * $deltaY));
    }

}
