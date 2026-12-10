<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Events;

use DateTimeImmutable;
use DateTimeZone;
use Events\MonthCalendar;
use Nata\ORM\Entity;
use PHPUnit\Framework\TestCase;

/**
 * A month of the agenda as a calendar: weeks Monday to Sunday, events by
 * local day, the months allowed.
 */
class MonthCalendarTest extends TestCase {

/**
 * December 2026 starts on a Tuesday and ends on a Thursday: five weeks, from
 * Monday 30 November to Sunday 3 January.
 *
 * @return void
 */
    public function testWeeksStartOnMonday(): void {
        $weeks = (new MonthCalendar('2026-12', new DateTimeZone('Europe/Lisbon')))->weeks([], '2026-12-10');
        $this->assertCount(5, $weeks);
        $this->assertSame('2026-11-30', $weeks[0][0]['date']);
        $this->assertFalse($weeks[0][0]['in_month']);
        $this->assertSame(1, $weeks[0][0]['weekday']);
        $this->assertSame('2027-01-03', $weeks[4][6]['date']);
        $this->assertTrue($weeks[1][3]['today'], 'Thursday 10 December.');
    }

/**
 * Events by local day: one that starts late in UTC is on the local day; one
 * of several days is on each, starting there only on the first; one ending at
 * midnight does not take the next day.
 *
 * @return void
 */
    public function testEventsByLocalDay(): void {
        $calendar = new MonthCalendar('2026-07', new DateTimeZone('Europe/Lisbon'));
        $events = [
            // 23:30 UTC on 4 July is 00:30 on 5 July in Lisbon (summer time).
            new Entity(['title' => 'Noite', 'starts_at' => '2026-07-04 23:30:00', 'ends_at' => null]),
            new Entity(['title' => 'Festas', 'starts_at' => '2026-07-10 17:00:00', 'ends_at' => '2026-07-12 23:00:00']),
            new Entity(['title' => 'Até à meia-noite', 'starts_at' => '2026-07-20 19:00:00', 'ends_at' => '2026-07-20 23:00:00']),
        ];
        $days = [];
        foreach ($calendar->weeks($events, '2026-07-01') as $week) {
            foreach ($week as $day) {
                $days[$day['date']] = array_map(fn (array $entry): string => $entry['event']->title . ($entry['starts_here'] ? '' : ' (continua)'), $day['events']);
            }
        }
        $this->assertSame([], $days['2026-07-04']);
        $this->assertSame(['Noite'], $days['2026-07-05']);
        $this->assertSame(['Festas'], $days['2026-07-10']);
        $this->assertSame(['Festas (continua)'], $days['2026-07-11']);
        // 23:00 UTC on 12 July is midnight in Lisbon: the 13th stays free.
        $this->assertSame(['Festas (continua)'], $days['2026-07-12']);
        $this->assertSame([], $days['2026-07-13'], 'Ends at midnight, local.');
        $this->assertSame(['Até à meia-noite'], $days['2026-07-20']);
        $this->assertSame([], $days['2026-07-21']);
    }

/**
 * The UTC range of a month in local time.
 *
 * @return void
 */
    public function testUtcRange(): void {
        $this->assertSame(['2026-06-30 23:00:00', '2026-07-31 23:00:00'], (new MonthCalendar('2026-07', new DateTimeZone('Europe/Lisbon')))->utcRange());
    }

/**
 * Only real months within the range of the current one.
 *
 * @return void
 */
    public function testParse(): void {
        $today = new DateTimeImmutable('2026-12-10', new DateTimeZone('Europe/Lisbon'));
        $this->assertSame('2026-12', MonthCalendar::parse('2026-12', $today));
        $this->assertSame('2028-12', MonthCalendar::parse('2028-12', $today));
        $this->assertNull(MonthCalendar::parse('2029-01', $today));
        $this->assertSame('2024-12', MonthCalendar::parse('2024-12', $today));
        $this->assertNull(MonthCalendar::parse('2024-11', $today));
        $this->assertNull(MonthCalendar::parse('2026-13', $today));
        $this->assertNull(MonthCalendar::parse('2026-1', $today));
    }

}
