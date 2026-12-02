<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Calendar;

use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;

/**
 * Business days of the current tenant: Monday to Friday, without the holidays
 * of its concelho (HolidayCalendar). The deadlines of the inbox count from the
 * day of the request, in the display timezone.
 */
class BusinessDays {

/**
 * Holidays.
 *
 * @var \App\Core\Calendar\HolidayCalendar
 */
    private HolidayCalendar $_calendar;

/**
 * Constructor.
 *
 * @param \App\Core\Calendar\HolidayCalendar|null $calendar Holidays (null: the tenant's).
 */
    public function __construct(?HolidayCalendar $calendar = null) {
        $this->_calendar = $calendar ?? new HolidayCalendar();
    }

/**
 * The date some business days after a date (the date itself does not count),
 * as Y-m-d.
 *
 * @param string $date Y-m-d.
 * @param int $days Business days (0: the date itself if it is a business day, else the next one).
 * @return string
 */
    public function add(string $date, int $days): string {
        $current = new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone('UTC'));
        if ($days <= 0) {
            while (!$this->isBusinessDay($current->format('Y-m-d'))) {
                $current = $current->modify('+1 day');
            }

            return $current->format('Y-m-d');
        }
        $left = $days;
        while ($left > 0) {
            $current = $current->modify('+1 day');
            if ($this->isBusinessDay($current->format('Y-m-d'))) {
                $left--;
            }
        }

        return $current->format('Y-m-d');
    }

/**
 * Whether a date is a business day.
 *
 * @param string $date Y-m-d.
 * @return bool
 */
    public function isBusinessDay(string $date): bool {
        $weekday = (int)(new DateTimeImmutable($date . ' 00:00:00', new DateTimeZone('UTC')))->format('N');

        return $weekday <= 5 && !$this->_calendar->isHoliday($date);
    }

/**
 * Today in the display timezone, as Y-m-d.
 *
 * @return string
 */
    public static function today(): string {
        return (new DateTimeImmutable('now', new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'))))->format('Y-m-d');
    }

}
