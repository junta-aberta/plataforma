<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Transit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TestCase\Fixture\GtfsFixture;
use Transit\Service\GtfsFeed;

/**
 * Reading a GTFS feed: the stops (not the stations), the validity, the lines
 * of each stop, and the departures: the weekdays of calendar, the exceptions
 * of calendar_dates, a time after midnight (25:10, a trip of the day before),
 * never at the last stop of a trip nor where nobody gets on, in UTC.
 */
class GtfsFeedTest extends TestCase {

/**
 * The feed of the test: line 10 on weekdays (Monday to Friday) in December
 * 2026, not on Tuesday 8 (holiday), plus a special trip that day; a night
 * trip at 25:10 on weekdays.
 *
 * @return \Transit\Service\GtfsFeed
 */
    private function _feed(): GtfsFeed {
        $path = TMP . 'gtfs-test' . DS . 'semana-' . bin2hex(random_bytes(4)) . '.zip';
        GtfsFixture::zip($path, [
            'agency.txt' => [['agency_id', 'agency_name', 'agency_url', 'agency_timezone'], ['A', 'Exemplo', 'https://autocarros.example', 'Europe/Lisbon']],
            'stops.txt' => [
                ["\xEF\xBB\xBFstop_id", 'stop_name', 'stop_lat', 'stop_lon', 'location_type'],
                ['S1', 'Largo da Igreja', '41.4', '-8.3', '0'],
                ['S2', 'Rua Nova, n.º 2', '41.5', '-8.4', ''],
                ['S3', 'Centro', '41.6', '-8.5', '0'],
                ['E1', 'Estação', '41.7', '-8.6', '1'],
                ['S4', 'LARGO DA IGREJA', '41.41', '-8.31', '0'],
            ],
            'routes.txt' => [['route_id', 'route_short_name', 'route_long_name', 'route_type'], ['R10', '10', 'Igreja - Centro', '3'], ['R20', '', 'Linha Noturna', '3'], ['R30', '30', 'CIRCULAR DO VALE (VIA CENTRO)', '3']],
            'trips.txt' => [
                ['route_id', 'service_id', 'trip_id', 'trip_headsign'],
                ['R10', 'WEEK', 'T1', 'Centro'],
                ['R10', 'SPECIAL', 'T2', 'Centro (feriado)'],
                ['R20', 'WEEK', 'T3', ''],
                ['R30', 'EXTRA', 'T4', 'LARGO DA IGREJA - CENTRO'],
                ['R30', 'EXTRA', 'T5', 'LARGO DA IGREJA - LARGO DA IGREJA'],
                ['R30', 'EXTRA', 'T6', 'CENTRO - LARGO DA IGREJA'],
            ],
            'stop_times.txt' => [
                ['trip_id', 'arrival_time', 'departure_time', 'stop_id', 'stop_sequence', 'pickup_type'],
                ['T1', '08:00:00', '08:00:00', 'S1', '1', '0'],
                ['T1', '08:05:00', '08:05:00', 'S2', '2', '1'],
                ['T1', '08:20:00', '08:20:00', 'S3', '3', '0'],
                ['T2', '10:00:00', '10:00:00', 'S1', '1', ''],
                ['T2', '10:20:00', '10:20:00', 'S3', '2', ''],
                ['T3', '25:10:00', '25:10:00', 'S1', '1', '0'],
                ['T3', '25:30:00', '25:30:00', 'S3', '2', '0'],
                ['T4', '12:00:00', '12:00:00', 'S1', '1', '0'],
                ['T4', '12:20:00', '12:20:00', 'S3', '2', '0'],
                ['T5', '13:00:00', '13:00:00', 'S1', '1', '0'],
                ['T5', '13:20:00', '13:20:00', 'S3', '2', '0'],
                ['T5', '13:40:00', '13:40:00', 'S1', '3', '0'],
                ['T6', '14:00:00', '14:00:00', 'S1', '1', '0'],
                ['T6', '14:20:00', '14:20:00', 'S4', '2', '0'],
            ],
            'calendar.txt' => [['service_id', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'start_date', 'end_date'], ['WEEK', '1', '1', '1', '1', '1', '0', '0', '20261201', '20261231']],
            'calendar_dates.txt' => [['service_id', 'date', 'exception_type'], ['WEEK', '20261208', '2'], ['SPECIAL', '20261208', '1'], ['EXTRA', '20261210', '1']],
        ]);

        return new GtfsFeed($path);
    }

/**
 * The stops (no station), the lines of each, the validity without
 * feed_info, the timezone.
 *
 * @return void
 */
    public function testStopsAndValidity(): void {
        $feed = $this->_feed();
        $stops = $feed->stops();
        $this->assertSame(['S1', 'S2', 'S3', 'S4'], array_keys($stops), 'The station is not a stop; the BOM of the header is ignored.');
        $this->assertSame('Largo da Igreja', $stops['S4']['name'], 'A name in capitals in the usual form.');
        $this->assertSame('Rua Nova, n.º 2', $stops['S2']['name']);
        $this->assertSame(41.4, $stops['S1']['latitude']);
        $this->assertSame(['10', '30', 'Linha Noturna'], $feed->routesByStop()['S1']);
        $this->assertSame('2026-12-31', $feed->validUntil());
        $this->assertNull($feed->version());
        $this->assertSame('Europe/Lisbon', $feed->timezone()->getName());
    }

/**
 * Monday 7 to Wednesday 9 December: the trips of each day, the holiday's
 * exception, the night trip on the next day, nothing at S3 (the last stop)
 * nor at S2 (nobody gets on).
 *
 * @return void
 */
    public function testDepartures(): void {
        $departures = $this->_feed()->departures(['S1', 'S2', 'S3'], '2026-12-07', 3);
        $this->assertSame([
            ['stop_code' => 'S1', 'departs_at' => '2026-12-07 08:00:00', 'route' => '10', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro', 'circular' => false],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-08 01:10:00', 'route' => 'Linha Noturna', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro', 'circular' => false],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-08 10:00:00', 'route' => '10', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro (feriado)', 'circular' => false],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-09 08:00:00', 'route' => '10', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro', 'circular' => false],
        ], $departures, 'No service on Sunday 6 (no night trip on Monday 7); Monday 7\'s night trip at 01:10 of Tuesday 8; Tuesday 8 only the special trip; Wednesday 9\'s night trip is on Thursday 10, outside. December: Lisbon is UTC.');
        $this->assertSame([], $this->_feed()->departures(['S1'], '2027-01-04', 7), 'After the end of the service.');
        $this->assertSame([], $this->_feed()->departures([], '2026-12-07', 3));
    }

/**
 * Thursday 10 December: where each bus goes. A headsign "origin - destination"
 * gives the destination; a circular one (the same place twice), the name of
 * the line; one ending at a stop of the same name as this one, from here a
 * loop, the name of the line too; without a headsign (the night trip), the
 * last stop. The weekday trip runs too, and the circular one passes S3 (not
 * its last stop).
 *
 * @return void
 */
    public function testDestinations(): void {
        $this->assertSame([
            ['stop_code' => 'S1', 'departs_at' => '2026-12-10 01:10:00', 'route' => 'Linha Noturna', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro', 'circular' => false],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-10 08:00:00', 'route' => '10', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro', 'circular' => false],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-10 12:00:00', 'route' => '30', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Centro', 'circular' => false],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-10 13:00:00', 'route' => '30', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Circular do Vale (via Centro)', 'circular' => true],
            ['stop_code' => 'S3', 'departs_at' => '2026-12-10 13:20:00', 'route' => '30', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Circular do Vale (via Centro)', 'circular' => true],
            ['stop_code' => 'S1', 'departs_at' => '2026-12-10 14:00:00', 'route' => '30', 'mode' => 'bus', 'trip_name' => null, 'headsign' => 'Circular do Vale (via Centro)', 'circular' => true],
        ], $this->_feed()->departures(['S1', 'S3'], '2026-12-10', 1));
    }

/**
 * A railway (CP's shape): the stations are rail stops, each departure has
 * the number of the train, and the names come back with their accents when
 * the feed is read with the list of words.
 *
 * @return void
 */
    public function testRailway(): void {
        $path = GtfsFixture::zip(TMP . 'gtfs-test' . DS . 'comboios-' . bin2hex(random_bytes(4)) . '.zip', GtfsFixture::railway([new DateTimeImmutable('2026-12-10 09:00:00', new DateTimeZone('Europe/Lisbon'))], '2026-12-01', '2026-12-31'));
        $feed = new GtfsFeed($path, 200000000, ['Campanha' => 'Campanhã', 'Guimaraes' => 'Guimarães']);
        $this->assertSame(['C1' => ['routes' => ['R'], 'mode' => 'rail'], 'C2' => ['routes' => ['R'], 'mode' => 'rail']], $feed->servedStops());
        $this->assertSame('Guimarães', $feed->stops()['C1']['name']);
        $this->assertSame([
            ['stop_code' => 'C1', 'departs_at' => '2026-12-10 09:00:00', 'route' => 'R', 'mode' => 'rail', 'trip_name' => '860', 'headsign' => 'Porto Campanhã', 'circular' => false],
        ], $feed->departures(['C1'], '2026-12-10', 1));
        $this->assertSame('Porto Campanha', (new GtfsFeed($path))->departures(['C1'], '2026-12-10', 1)[0]['headsign'], 'Without the list, as the feed writes it.');
        $this->assertSame('bus', GtfsFeed::mode('3'));
        $this->assertSame('rail', GtfsFeed::mode('106'));
    }

/**
 * A file that is not a GTFS feed.
 *
 * @return void
 */
    public function testNotAFeed(): void {
        $path = GtfsFixture::zip(TMP . 'gtfs-test' . DS . 'vazio-' . bin2hex(random_bytes(4)) . '.zip', ['readme.txt' => [['nada']]]);
        $this->expectException(RuntimeException::class);
        new GtfsFeed($path);
    }

}
