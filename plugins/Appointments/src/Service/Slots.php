<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Appointments\Service;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The pure part of the free times (copied from marcarte's
 * Availability\Slots, with desks instead of busy intervals): given the
 * opening ranges of a day (local time), which start times still have a free
 * desk. No database, so the edge cases (a break, the change of time) are
 * tested directly.
 *
 * - Start times are every `minutes` from the start of each range, in local
 *   time; one that does not exist (the hour skipped in March) is never
 *   offered.
 * - An appointment ends inside its range.
 * - A start time is free while fewer than `desks` appointments start then.
 */
class Slots {

/**
 * Free start times of a day.
 *
 * @param string $date Day (Y-m-d, local).
 * @param array<int, array{0: string, 1: string}> $ranges Opening ranges 'HH:MM' (local).
 * @param array<string, int> $taken 'HH:MM' => appointments starting then.
 * @param int $minutes Length of an appointment.
 * @param int $desks Appointments at the same time.
 * @param int|null $earliest Starts before this timestamp are not offered (now plus the notice).
 * @param string $timezone Local timezone.
 * @return array<string, int> 'HH:MM' => start timestamp, by time.
 */
    public static function compute(string $date, array $ranges, array $taken, int $minutes, int $desks, ?int $earliest = null, string $timezone = 'Europe/Lisbon'): array {
        $minutes = max(5, $minutes);
        $slots = [];
        foreach ($ranges as $range) {
            $rangeEnd = self::timestamp($date, (string)$range[1], $timezone);
            if ($rangeEnd === null) {
                continue;
            }
            for ($offset = self::_minutes((string)$range[0]); $offset < self::_minutes((string)$range[1]); $offset += $minutes) {
                $time = sprintf('%02d:%02d', intdiv($offset, 60), $offset % 60);
                $start = self::timestamp($date, $time, $timezone);
                if ($start === null) {
                    continue;
                }
                if ($start + $minutes * 60 > $rangeEnd) {
                    break;
                }
                if (($earliest !== null && $start < $earliest) || ($taken[$time] ?? 0) >= max(1, $desks)) {
                    continue;
                }
                $slots[$time] = $start;
            }
        }
        ksort($slots);

        return $slots;
    }

/**
 * The timestamp of a local day and time, or null when that local time does
 * not exist (skipped by the change of time).
 *
 * @param string $date Day (Y-m-d).
 * @param string $time Time (HH:MM).
 * @param string $timezone Timezone.
 * @return int|null
 */
    public static function timestamp(string $date, string $time, string $timezone = 'Europe/Lisbon'): ?int {
        $moment = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, new DateTimeZone($timezone));
        if ($moment === false || $moment->format('Y-m-d H:i') !== $date . ' ' . $time) {
            return null;
        }

        return $moment->getTimestamp();
    }

/**
 * 'HH:MM' as minutes after midnight.
 *
 * @param string $time Time.
 * @return int
 */
    private static function _minutes(string $time): int {
        [$hours, $minutes] = array_map('intval', explode(':', $time) + [0, 0]);

        return $hours * 60 + $minutes;
    }

}
