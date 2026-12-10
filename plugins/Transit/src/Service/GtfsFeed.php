<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Service;

use DateTimeImmutable;
use DateTimeZone;
use Generator;
use RuntimeException;
use ZipArchive;

/**
 * A GTFS feed (static schedule, https://gtfs.org/schedule/reference/) read
 * from its ZIP: the stops, the period of validity and the departures of some
 * stops on some days. The files are read as streams, row by row, and only the
 * known ones (stops, routes, trips, stop_times, calendar, calendar_dates,
 * agency, feed_info); a file bigger than Transit.maxEntryBytes is refused.
 *
 * A departure is a stop of a trip where people get on (not the last stop of
 * the trip, not pickup_type 1), on a day its service runs (calendar plus the
 * exceptions of calendar_dates). The times of the feed are of the agency's
 * timezone and can pass 24:00 (a trip that started the day before).
 */
class GtfsFeed {

/**
 * The ZIP.
 *
 * @var \ZipArchive
 */
    private ZipArchive $_zip;

/**
 * Biggest file of the ZIP read, in bytes.
 *
 * @var int
 */
    private int $_maxEntryBytes;

/**
 * Words written without their accents in the feed, and how they are written
 * (GtfsText::accents()): some feeds (CP) leave the accents out.
 *
 * @var array<string, string>
 */
    private array $_accents;

/**
 * Opens a feed.
 *
 * @param string $path ZIP file.
 * @param int $maxEntryBytes Biggest file of the ZIP read, in bytes.
 * @param array<string, string> $accents Words to write with their accents (word => word).
 * @throws \RuntimeException Not a ZIP with stops.txt and stop_times.txt.
 */
    public function __construct(string $path, int $maxEntryBytes = 200000000, array $accents = []) {
        $this->_accents = $accents;
        $this->_zip = new ZipArchive();
        if ($this->_zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The GTFS feed is not a ZIP file.');
        }
        $this->_maxEntryBytes = $maxEntryBytes;
        foreach (['stops.txt', 'stop_times.txt', 'trips.txt', 'routes.txt'] as $required) {
            if ($this->_entry($required) === null) {
                throw new RuntimeException(sprintf('The GTFS feed has no %s.', $required));
            }
        }
    }

/**
 * Closes the ZIP.
 */
    public function __destruct() {
        $this->_zip->close();
    }

/**
 * The timezone of the times (the first agency's; Europe/Lisbon without one).
 *
 * @return \DateTimeZone
 */
    public function timezone(): DateTimeZone {
        foreach ($this->_rows('agency.txt') as $row) {
            $name = trim((string)($row['agency_timezone'] ?? ''));
            if ($name !== '' && in_array($name, DateTimeZone::listIdentifiers(), true)) {
                return new DateTimeZone($name);
            }
            break;
        }

        return new DateTimeZone('Europe/Lisbon');
    }

/**
 * The last day of the schedule (Y-m-d): feed_info's feed_end_date, else the
 * last day of calendar and calendar_dates; null if unknown.
 *
 * @return string|null
 */
    public function validUntil(): ?string {
        foreach ($this->_rows('feed_info.txt') as $row) {
            $end = self::_day((string)($row['feed_end_date'] ?? ''));
            if ($end !== null) {
                return $end;
            }
            break;
        }
        $last = null;
        foreach ($this->_rows('calendar.txt') as $row) {
            $end = self::_day((string)($row['end_date'] ?? ''));
            if ($end !== null && ($last === null || $end > $last)) {
                $last = $end;
            }
        }
        foreach ($this->_rows('calendar_dates.txt') as $row) {
            $day = self::_day((string)($row['date'] ?? ''));
            if ($day !== null && (string)($row['exception_type'] ?? '') === '1' && ($last === null || $day > $last)) {
                $last = $day;
            }
        }

        return $last;
    }

/**
 * The version of the feed (feed_info's feed_version), or null.
 *
 * @return string|null
 */
    public function version(): ?string {
        foreach ($this->_rows('feed_info.txt') as $row) {
            $version = trim((string)($row['feed_version'] ?? ''));

            return $version === '' ? null : mb_substr($version, 0, 60);
        }

        return null;
    }

/**
 * The stops where people wait (location_type empty or 0): stop_id => name
 * (GtfsText::tidy()), latitude, longitude.
 *
 * @return array<string, array{name: string, latitude: float|null, longitude: float|null}>
 */
    public function stops(): array {
        $stops = [];
        foreach ($this->_rows('stops.txt') as $row) {
            $code = trim((string)($row['stop_id'] ?? ''));
            $type = trim((string)($row['location_type'] ?? ''));
            if ($code === '' || ($type !== '' && $type !== '0')) {
                continue;
            }
            $latitude = trim((string)($row['stop_lat'] ?? ''));
            $longitude = trim((string)($row['stop_lon'] ?? ''));
            $stops[mb_substr($code, 0, 64)] = [
                'name' => mb_substr($this->_name((string)($row['stop_name'] ?? '')) ?: $code, 0, 200),
                'latitude' => is_numeric($latitude) ? (float)$latitude : null,
                'longitude' => is_numeric($longitude) ? (float)$longitude : null,
            ];
        }

        return $stops;
    }

/**
 * The lines that stop at each stop (route_short_name, in order): stop_id =>
 * names. It tells apart the stops of the same name (the two sides of a road).
 *
 * @return array<string, array<int, string>>
 */
    public function routesByStop(): array {
        return array_map(fn (array $stop): array => $stop['routes'], $this->servedStops());
    }

/**
 * The stops some line serves: stop_id => its lines (route_short_name, in
 * order) and its mode ('rail' when a train stops there, else 'bus').
 *
 * @return array<string, array{routes: array<int, string>, mode: string}>
 */
    public function servedStops(): array {
        $routes = [];
        foreach ($this->_rows('routes.txt') as $row) {
            $routes[(string)($row['route_id'] ?? '')] = [
                'name' => GtfsText::accents(trim((string)($row['route_short_name'] ?? '')) ?: trim((string)($row['route_long_name'] ?? '')), $this->_accents),
                'mode' => self::mode((string)($row['route_type'] ?? '')),
            ];
        }
        $tripRoutes = [];
        foreach ($this->_rows('trips.txt') as $row) {
            $tripRoutes[(string)($row['trip_id'] ?? '')] = $routes[(string)($row['route_id'] ?? '')] ?? null;
        }
        $byStop = [];
        $modes = [];
        foreach ($this->_rows('stop_times.txt') as $row) {
            $route = $tripRoutes[(string)($row['trip_id'] ?? '')] ?? null;
            if ($route === null || $route['name'] === '') {
                continue;
            }
            $stop = (string)($row['stop_id'] ?? '');
            $byStop[$stop][$route['name']] = true;
            if ($route['mode'] === 'rail') {
                $modes[$stop] = 'rail';
            }
        }
        $result = [];
        foreach ($byStop as $stop => $names) {
            $names = array_map('strval', array_keys($names));
            sort($names, SORT_NATURAL);
            $result[(string)$stop] = ['routes' => $names, 'mode' => $modes[$stop] ?? 'bus'];
        }

        return $result;
    }

/**
 * The mode of a route_type: 'rail' for trains (2, and 100 to 199 of the
 * extended types), else 'bus'.
 *
 * @param string $routeType route_type.
 * @return string
 */
    public static function mode(string $routeType): string {
        $type = (int)trim($routeType);

        return $type === 2 || ($type >= 100 && $type <= 199) ? 'rail' : 'bus';
    }
/**
 * The departures of some stops, on the days from one (local) for a number of
 * days, by time. headsign is where the bus goes (_destination()); on a
 * circular trip (circular true) it is the name of the line, or null. mode is
 * 'rail' or 'bus' (route_type), trip_name the trip_short_name (the number of
 * a train), or null.
 *
 * @param array<int, string> $stopCodes stop_id of the stops.
 * @param string $firstDay First day (Y-m-d, in the feed's timezone).
 * @param int $days Number of days.
 * @return array<int, array{stop_code: string, departs_at: string, route: string, mode: string, trip_name: string|null, headsign: string|null, circular: bool}> departs_at in UTC (Y-m-d H:i:s).
 */
    public function departures(array $stopCodes, string $firstDay, int $days): array {
        $wanted = array_fill_keys($stopCodes, true);
        if ($wanted === [] || $days < 1) {
            return [];
        }
        $timezone = $this->timezone();
        // A trip of the day before can run after midnight: one day more before.
        $serviceDays = [];
        $start = new DateTimeImmutable($firstDay, $timezone);
        for ($offset = -1; $offset < $days; $offset++) {
            $serviceDays[] = $start->modify(sprintf('%+d days', $offset))->format('Y-m-d');
        }
        $running = $this->_runningServices($serviceDays);
        if ($running === []) {
            return [];
        }

        $routes = [];
        foreach ($this->_rows('routes.txt') as $row) {
            $longName = $this->_name((string)($row['route_long_name'] ?? ''));
            $name = GtfsText::accents(trim((string)($row['route_short_name'] ?? '')), $this->_accents) ?: $longName;
            $routes[(string)($row['route_id'] ?? '')] = ['name' => mb_substr($name, 0, 100), 'long_name' => $longName, 'mode' => self::mode((string)($row['route_type'] ?? ''))];
        }
        $trips = [];
        foreach ($this->_rows('trips.txt') as $row) {
            $service = (string)($row['service_id'] ?? '');
            if (!isset($running[$service])) {
                continue;
            }
            $route = $routes[(string)($row['route_id'] ?? '')] ?? ['name' => '', 'long_name' => '', 'mode' => 'bus'];
            $tripName = trim((string)($row['trip_short_name'] ?? ''));
            $trips[(string)($row['trip_id'] ?? '')] = [
                'service' => $service,
                'route' => $route['name'],
                'long_name' => $route['long_name'],
                'mode' => $route['mode'],
                'trip_name' => $tripName === '' ? null : mb_substr($tripName, 0, 50),
                'headsign' => trim((string)($row['trip_headsign'] ?? '')),
            ];
        }

        // One pass: the first and last stops of each trip, and the times at the stops wanted.
        $firstSequence = [];
        $ends = [];
        $lastSequence = [];
        $candidates = [];
        foreach ($this->_rows('stop_times.txt') as $row) {
            $trip = (string)($row['trip_id'] ?? '');
            if (!isset($trips[$trip])) {
                continue;
            }
            $sequence = (int)($row['stop_sequence'] ?? 0);
            $stop = (string)($row['stop_id'] ?? '');
            if (!isset($lastSequence[$trip]) || $sequence > $lastSequence[$trip]) {
                $lastSequence[$trip] = $sequence;
                $ends[$trip]['last'] = $stop;
            }
            if (!isset($firstSequence[$trip]) || $sequence < $firstSequence[$trip]) {
                $firstSequence[$trip] = $sequence;
                $ends[$trip]['first'] = $stop;
            }
            if (!isset($wanted[$stop]) || trim((string)($row['pickup_type'] ?? '')) === '1') {
                continue;
            }
            $seconds = self::_seconds((string)($row['departure_time'] ?? '') ?: (string)($row['arrival_time'] ?? ''));
            if ($seconds !== null) {
                $candidates[] = [$trip, $stop, $sequence, $seconds];
            }
        }

        $destinations = $this->_destinations($trips, $ends, array_unique(array_column($candidates, 0)));
        $here = array_intersect_key(array_map(fn (array $stop): string => mb_strtolower($stop['name']), $this->stops()), $wanted);
        $utc = new DateTimeZone('UTC');
        $from = $start->setTimezone($utc)->format('Y-m-d H:i:s');
        $until = $start->modify(sprintf('+%d days', $days))->setTimezone($utc)->format('Y-m-d H:i:s');
        $departures = [];
        foreach ($candidates as [$trip, $stop, $sequence, $seconds]) {
            if ($sequence >= $lastSequence[$trip]) {
                continue;
            }
            foreach ($running[$trips[$trip]['service']] as $day) {
                // GTFS times count from noon minus 12 h: right across the summer time change.
                $moment = (new DateTimeImmutable($day . ' 12:00:00', $timezone))->modify('-12 hours')->modify(sprintf('+%d seconds', $seconds))->setTimezone($utc)->format('Y-m-d H:i:s');
                if ($moment < $from || $moment >= $until) {
                    continue;
                }
                $destination = $destinations[$trip];
                // A trip that ends at another stop of the same name (the other side
                // of the road) is, from here, a loop: the name of the line says more.
                if (!$destination['circular'] && $destination['headsign'] !== null && mb_strtolower($destination['headsign']) === ($here[$stop] ?? null)) {
                    $destination = ['headsign' => $trips[$trip]['long_name'] === '' ? null : mb_substr($trips[$trip]['long_name'], 0, 200), 'circular' => true];
                }
                $departures[] = ['stop_code' => $stop, 'departs_at' => $moment, 'route' => $trips[$trip]['route'], 'mode' => $trips[$trip]['mode'], 'trip_name' => $trips[$trip]['trip_name']] + $destination;
            }
        }
        usort($departures, fn (array $first, array $second): int => [$first['departs_at'], $first['stop_code'], $first['route']] <=> [$second['departs_at'], $second['stop_code'], $second['route']]);

        return $departures;
    }

/**
 * Where each trip goes: trip_id => headsign, circular.
 *
 * Some feeds write the trip_headsign as "origin - destination" (Guimabus):
 * then the destination; when both are the same place the trip is circular,
 * and the name of the line says more ("Circular Carvalhos - Abação"). Without
 * a headsign, the last stop of the trip (circular when it is the first).
 *
 * @param array<string, array{route: string, long_name: string, headsign: string}> $trips Trips.
 * @param array<string, array{first?: string, last?: string}> $ends First and last stop of each trip.
 * @param array<int, string> $wanted The trips with a departure.
 * @return array<string, array{headsign: string|null, circular: bool}>
 */
    private function _destinations(array $trips, array $ends, array $wanted): array {
        $stopNames = null;
        $destinations = [];
        foreach ($wanted as $trip) {
            $headsign = $trips[$trip]['headsign'];
            if ($headsign !== '') {
                $places = explode(' - ', $headsign);
                $circular = count($places) === 2 && mb_strtolower(trim($places[0])) === mb_strtolower(trim($places[1]));
                $destination = count($places) === 2 ? trim($places[1]) : $headsign;
            } else {
                $stopNames ??= array_map(fn (array $stop): string => $stop['name'], $this->stops());
                $first = $stopNames[$ends[$trip]['first'] ?? ''] ?? '';
                $destination = $stopNames[$ends[$trip]['last'] ?? ''] ?? '';
                $circular = $destination !== '' && $destination === $first;
            }
            $text = $circular ? $trips[$trip]['long_name'] : $this->_name($destination);
            $destinations[$trip] = ['headsign' => $text === '' ? null : mb_substr($text, 0, 200), 'circular' => $circular];
        }

        return $destinations;
    }

/**
 * A name of the feed as the site shows it: in the usual form
 * (GtfsText::tidy()) and with the accents the feed left out.
 *
 * @param string $text Name.
 * @return string
 */
    private function _name(string $text): string {
        return GtfsText::accents(GtfsText::tidy($text), $this->_accents);
    }

/**
 * The services that run on some days: service_id => days.
 *
 * @param array<int, string> $days Days (Y-m-d).
 * @return array<string, array<int, string>>
 */
    private function _runningServices(array $days): array {
        $weekdays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $running = [];
        foreach ($this->_rows('calendar.txt') as $row) {
            $start = self::_day((string)($row['start_date'] ?? ''));
            $end = self::_day((string)($row['end_date'] ?? ''));
            if ($start === null || $end === null) {
                continue;
            }
            foreach ($days as $day) {
                $weekday = $weekdays[(int)(new DateTimeImmutable($day))->format('N') - 1];
                if ($day >= $start && $day <= $end && (string)($row[$weekday] ?? '') === '1') {
                    $running[(string)($row['service_id'] ?? '')][$day] = true;
                }
            }
        }
        $wanted = array_fill_keys($days, true);
        foreach ($this->_rows('calendar_dates.txt') as $row) {
            $day = self::_day((string)($row['date'] ?? ''));
            if ($day === null || !isset($wanted[$day])) {
                continue;
            }
            $service = (string)($row['service_id'] ?? '');
            $type = (string)($row['exception_type'] ?? '');
            if ($type === '1') {
                $running[$service][$day] = true;
            } elseif ($type === '2') {
                unset($running[$service][$day]);
            }
        }
        $result = [];
        foreach ($running as $service => $serviceDays) {
            if ($serviceDays !== []) {
                $result[(string)$service] = array_keys($serviceDays);
            }
        }

        return $result;
    }

/**
 * The rows of a file of the feed, by the names of its header (nothing if the
 * file is missing).
 *
 * @param string $name File name.
 * @return \Generator<int, array<string, string>>
 * @throws \RuntimeException A file too big.
 */
    private function _rows(string $name): Generator {
        $entry = $this->_entry($name);
        if ($entry === null) {
            return;
        }
        if ((int)$entry['size'] > $this->_maxEntryBytes) {
            throw new RuntimeException(sprintf('%s of the GTFS feed is too big.', $name));
        }
        $stream = $this->_zip->getStream($entry['name']);
        if ($stream === false) {
            return;
        }
        try {
            $header = fgetcsv($stream, 0, ',', '"', '');
            if (!is_array($header)) {
                return;
            }
            $header = array_map(fn ($column): string => trim((string)$column), $header);
            $header[0] = (string)preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $count = count($header);
            while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                $values = array_pad(array_slice($values, 0, $count), $count, '');
                yield array_combine($header, array_map(fn ($value): string => (string)$value, $values));
            }
        } finally {
            fclose($stream);
        }
    }

/**
 * A file of the ZIP, at its root or in one folder.
 *
 * @param string $name File name.
 * @return array{name: string, size: int}|null
 */
    private function _entry(string $name): ?array {
        for ($index = 0; $index < $this->_zip->numFiles; $index++) {
            $stat = $this->_zip->statIndex($index);
            if ($stat !== false && ($stat['name'] === $name || preg_match('#^[^/]+/' . preg_quote($name, '#') . '$#', $stat['name']))) {
                return ['name' => $stat['name'], 'size' => (int)$stat['size']];
            }
        }

        return null;
    }

/**
 * A GTFS date (YYYYMMDD) as Y-m-d, or null.
 *
 * @param string $value Value.
 * @return string|null
 */
    private static function _day(string $value): ?string {
        $value = trim($value);

        return preg_match('/^(\d{4})(\d{2})(\d{2})$/', $value, $parts) && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) ? sprintf('%s-%s-%s', $parts[1], $parts[2], $parts[3]) : null;
    }

/**
 * A GTFS time (H:MM:SS, can pass 24) as seconds, or null.
 *
 * @param string $value Value.
 * @return int|null
 */
    private static function _seconds(string $value): ?int {
        return preg_match('/^\s*(\d{1,2}):(\d{2}):(\d{2})\s*$/', $value, $parts) ? (int)$parts[1] * 3600 + (int)$parts[2] * 60 + (int)$parts[3] : null;
    }

}
