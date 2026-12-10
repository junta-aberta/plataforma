<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Events;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * A month of the agenda as a calendar: the weeks (Monday to Sunday) that
 * cover the month, each day with the events on it, in local time. An event
 * of several days is on each of them.
 */
class MonthCalendar {

/**
 * How far from the current month the calendar goes, in months (beyond it,
 * 404: crawlers never walk an endless chain of empty months).
 *
 * @var int
 */
    public const RANGE_MONTHS = 24;

/**
 * First day of the month, local midnight.
 *
 * @var \DateTimeImmutable
 */
    private DateTimeImmutable $_first;

/**
 * Local timezone.
 *
 * @var \DateTimeZone
 */
    private DateTimeZone $_timezone;

/**
 * Month to show.
 *
 * @param string $month Month as Y-m.
 * @param \DateTimeZone $timezone Local timezone.
 */
    public function __construct(string $month, DateTimeZone $timezone) {
        $this->_timezone = $timezone;
        $this->_first = new DateTimeImmutable($month . '-01 00:00:00', $timezone);
    }

/**
 * The month of a `mes` parameter (Y-m), or null when it is not a month within
 * RANGE_MONTHS of today's.
 *
 * @param string $value Parameter.
 * @param \DateTimeImmutable $today Today, local.
 * @return string|null Y-m.
 */
    public static function parse(string $value, DateTimeImmutable $today): ?string {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $value, $match) || (int)$match[2] < 1 || (int)$match[2] > 12) {
            return null;
        }
        $distance = ((int)$match[1] - (int)$today->format('Y')) * 12 + ((int)$match[2] - (int)$today->format('n'));

        return abs($distance) <= self::RANGE_MONTHS ? $value : null;
    }

/**
 * Start and end of the month in UTC (Y-m-d H:i:s), to find its events.
 *
 * @return array{0: string, 1: string} Start (inclusive) and end (exclusive).
 */
    public function utcRange(): array {
        $utc = new DateTimeZone('UTC');

        return [
            $this->_first->setTimezone($utc)->format('Y-m-d H:i:s'),
            $this->_first->modify('first day of next month')->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

/**
 * The month (Y-m), the previous and the next one.
 *
 * @return array{current: string, previous: string, next: string, first: \DateTimeImmutable}
 */
    public function months(): array {
        return [
            'current' => $this->_first->format('Y-m'),
            'previous' => $this->_first->modify('first day of previous month')->format('Y-m'),
            'next' => $this->_first->modify('first day of next month')->format('Y-m'),
            'first' => $this->_first,
        ];
    }

/**
 * The weeks of the month, Monday to Sunday: each day with `date` (Y-m-d),
 * `day`, `weekday` (1-7), `in_month`, `today` and `events` (the events on that
 * local day, by start: `event` and `starts_here`, whether it starts that day).
 *
 * @param array $events Events (entities with starts_at and ends_at in UTC).
 * @param string $today Today, local, Y-m-d.
 * @return array<int, array<int, array>>
 */
    public function weeks(array $events, string $today): array {
        $byDay = [];
        foreach ($events as $event) {
            $start = $this->_local($event->starts_at);
            $end = $event->ends_at ? $this->_local($event->ends_at) : $start;
            if ($end < $start) {
                $end = $start;
            }
            // An event that ends at midnight does not take the next day.
            if ($end > $start && $end->format('H:i:s') === '00:00:00') {
                $end = $end->modify('-1 second');
            }
            $day = $start->setTime(0, 0);
            $last = $end->format('Y-m-d');
            while ($day->format('Y-m-d') <= $last) {
                $byDay[$day->format('Y-m-d')][] = ['event' => $event, 'starts_here' => $day->format('Y-m-d') === $start->format('Y-m-d')];
                $day = $day->modify('+1 day');
            }
        }

        $day = $this->_first->modify('-' . ((int)$this->_first->format('N') - 1) . ' days');
        $after = $this->_first->modify('last day of this month');
        $after = $after->modify('+' . (7 - (int)$after->format('N')) . ' days');
        $weeks = [];
        $week = [];
        while ($day <= $after) {
            $date = $day->format('Y-m-d');
            $week[] = [
                'date' => $date,
                'day' => (int)$day->format('j'),
                'weekday' => (int)$day->format('N'),
                'in_month' => $day->format('Y-m') === $this->_first->format('Y-m'),
                'today' => $date === $today,
                'events' => $byDay[$date] ?? [],
            ];
            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
            $day = $day->modify('+1 day');
        }

        return $weeks;
    }

/**
 * A stored UTC datetime in local time.
 *
 * @param mixed $value Value (string or DateTimeInterface).
 * @return \DateTimeImmutable
 */
    private function _local(mixed $value): DateTimeImmutable {
        $text = $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string)$value;

        return (new DateTimeImmutable($text, new DateTimeZone('UTC')))->setTimezone($this->_timezone);
    }

}
