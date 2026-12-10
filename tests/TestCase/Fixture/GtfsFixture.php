<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use ZipArchive;

/**
 * GTFS feeds of the tests (fictitious network, the shape of the real ones):
 * a ZIP written from rows, and the catalogue (CKAN package_show) that points
 * to it, both as local files (file://, Transit.allowFileUrls in the tests).
 *
 * The network: line 10, from "Largo da Igreja" (two stops of the same name,
 * S1 and S2) to "Centro" (S3, the last stop); a station (not a stop); a stop
 * no line serves (S9, as in a regional feed); service
 * WEEK every day of a period.
 */
class GtfsFixture {

/**
 * Writes a GTFS ZIP.
 *
 * @param string $path ZIP to write.
 * @param array<string, array<int, array<int, string>>> $files File name => rows (the first, the header).
 * @return string The path.
 * @throws \RuntimeException The ZIP cannot be written.
 */
    public static function zip(string $path, array $files): string {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The test GTFS cannot be written.');
        }
        foreach ($files as $name => $rows) {
            $lines = array_map(fn (array $row): string => implode(',', array_map(fn ($value): string => str_contains((string)$value, ',') ? '"' . $value . '"' : (string)$value, $row)), $rows);
            $zip->addFromString($name, implode("\r\n", $lines) . "\r\n");
        }
        $zip->close();

        return $path;
    }

/**
 * Writes the catalogue (CKAN package_show) of a ZIP: an old resource and the
 * newest one, which is the ZIP.
 *
 * @param string $path JSON to write.
 * @param string $zipPath The newest ZIP.
 * @return string file:// address of the catalogue.
 */
    public static function package(string $path, string $zipPath): string {
        $data = ['success' => true, 'result' => ['resources' => [
            ['format' => 'ZIP', 'url' => self::url(dirname($zipPath) . '/antigo.zip'), 'created' => '2025-01-10T10:00:00'],
            ['format' => 'GeoJSON', 'url' => self::url(dirname($zipPath) . '/paragens.geojson'), 'created' => '2027-01-10T10:00:00'],
            ['format' => 'ZIP', 'url' => self::url($zipPath), 'created' => '2026-04-27T10:00:00'],
        ]]];
        file_put_contents($path, json_encode($data));

        return self::url($path);
    }

/**
 * A local path as a file:// address.
 *
 * @param string $path Path.
 * @return string
 */
    public static function url(string $path): string {
        return 'file:///' . ltrim(str_replace('\\', '/', $path), '/');
    }

/**
 * The files of the test network, with trips leaving S1 at some local
 * moments (service WEEK from $from to $until).
 *
 * @param array<int, \DateTimeImmutable> $departures Moments the line 10 leaves S1 (and S2, 2 minutes later).
 * @param string $from First day of the service (Y-m-d).
 * @param string $until Last day of the service (Y-m-d).
 * @return array<string, array<int, array<int, string>>>
 */
    public static function network(array $departures, string $from, string $until): array {
        $timezone = new DateTimeZone('Europe/Lisbon');
        $trips = [['route_id', 'service_id', 'trip_id', 'trip_headsign']];
        $stopTimes = [['trip_id', 'arrival_time', 'departure_time', 'stop_id', 'stop_sequence', 'pickup_type']];
        $calendarDates = [['service_id', 'date', 'exception_type']];
        foreach (array_values($departures) as $index => $moment) {
            $local = $moment->setTimezone($timezone);
            $serviceDay = $local->format('Y-m-d');
            $seconds = $local->getTimestamp() - (new DateTimeImmutable($serviceDay . ' 00:00:00', $timezone))->getTimestamp();
            // Early in the morning: written as a trip of the day before (25:10:00).
            if ($seconds < 3 * 3600) {
                $seconds += 86400;
                $serviceDay = $local->modify('-1 day')->format('Y-m-d');
            }
            $service = 'DAY' . $index;
            $trip = 'T' . $index;
            $calendarDates[] = [$service, str_replace('-', '', $serviceDay), '1'];
            $trips[] = ['R10', $service, $trip, 'Centro'];
            $stopTimes[] = [$trip, self::_time($seconds), self::_time($seconds), 'S1', '1', '0'];
            $stopTimes[] = [$trip, self::_time($seconds + 120), self::_time($seconds + 120), 'S2', '2', '0'];
            $stopTimes[] = [$trip, self::_time($seconds + 900), self::_time($seconds + 900), 'S3', '3', '0'];
        }

        return [
            'agency.txt' => [['agency_id', 'agency_name', 'agency_url', 'agency_timezone'], ['A', 'Autocarros de Exemplo', 'https://autocarros.example', 'Europe/Lisbon']],
            'stops.txt' => [
                ['stop_id', 'stop_name', 'stop_lat', 'stop_lon', 'location_type'],
                ['S1', 'Largo da Igreja', '41.400000', '-8.300000', '0'],
                ['S2', 'Largo da Igreja', '41.400100', '-8.300100', ''],
                ['S3', 'Centro', '41.410000', '-8.310000', '0'],
                ['E1', 'Estação de Exemplo', '41.420000', '-8.320000', '1'],
                ['S9', 'Paragem de Outra Rede', '41.430000', '-8.330000', '0'],
            ],
            'routes.txt' => [['route_id', 'agency_id', 'route_short_name', 'route_long_name', 'route_type'], ['R10', 'A', '10', 'Igreja - Centro', '3']],
            'trips.txt' => $trips,
            'stop_times.txt' => $stopTimes,
            'calendar.txt' => [['service_id', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'start_date', 'end_date'], ['NONE', '0', '0', '0', '0', '0', '0', '0', str_replace('-', '', $from), str_replace('-', '', $until)]],
            'calendar_dates.txt' => $calendarDates,
            'feed_info.txt' => [['feed_publisher_name', 'feed_publisher_url', 'feed_lang', 'feed_start_date', 'feed_end_date', 'feed_version'], ['Exemplo', 'https://autocarros.example', 'pt', str_replace('-', '', $from), str_replace('-', '', $until), 'teste-1']],
        ];
    }

/**
 * The files of a test railway, the shape of CP's feed: station names without
 * accents ("Guimaraes", "Porto Campanha"), the kind of train as the
 * route_short_name (R), the number of the train as the trip_short_name and
 * the destination as the trip_headsign; trains leave C1 at some local moments.
 *
 * @param array<int, \DateTimeImmutable> $departures Moments a train leaves C1.
 * @param string $from First day of the service (Y-m-d).
 * @param string $until Last day of the service (Y-m-d).
 * @return array<string, array<int, array<int, string>>>
 */
    public static function railway(array $departures, string $from, string $until): array {
        $files = self::network($departures, $from, $until);
        $files['stops.txt'] = [
            ['stop_id', 'stop_name', 'stop_lat', 'stop_lon'],
            ['C1', 'Guimaraes', '41.440000', '-8.290000'],
            ['C2', 'Porto Campanha', '41.150000', '-8.580000'],
        ];
        $files['routes.txt'] = [['route_id', 'agency_id', 'route_short_name', 'route_long_name', 'route_type'], ['R10', 'A', 'R', 'Regional', '2']];
        $files['trips.txt'] = array_map(fn (array $row): array => $row[0] === 'route_id' ? [...$row, 'trip_short_name'] : [$row[0], $row[1], $row[2], 'Porto Campanha', (string)(860 + 2 * (int)substr($row[2], 1))], $files['trips.txt']);
        $stopTimes = [array_shift($files['stop_times.txt'])];
        foreach ($files['stop_times.txt'] as $row) {
            if ($row[3] === 'S1') {
                $stopTimes[] = [$row[0], $row[1], $row[2], 'C1', '1', '0'];
            } elseif ($row[3] === 'S3') {
                $stopTimes[] = [$row[0], $row[1], $row[2], 'C2', '2', '0'];
            }
        }
        $files['stop_times.txt'] = $stopTimes;

        return $files;
    }

/**
 * Seconds as a GTFS time (can pass 24:00).
 *
 * @param int $seconds Seconds.
 * @return string
 */
    private static function _time(int $seconds): string {
        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

}
