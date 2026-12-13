<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Hours;

use App\Core\Calendar\HolidayCalendar;
use App\Core\Calendar\Holidays;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Opening hours of one schedule of the current tenant: the junta's
 * (tenants.opening_hours) or a cemetery's (cemeteries.opening_hours).
 *
 * The week is up to two ranges per ISO weekday ("09:00"–"12:30"; none =
 * closed). What holds on a date, in this order: a special day of the schedule
 * (table special_days: other hours or closed), a holiday of the concelho
 * (HolidayCalendar, closed), the week. Times are local
 * (Config.displayTimezone), as people read them.
 */
class OpeningHours {

/**
 * Ranges a day can have.
 *
 * @var int
 */
    public const SLOTS = 2;

/**
 * Key of the junta's schedule.
 *
 * @var string
 */
    public const JUNTA = 'junta';

/**
 * Names of the weekdays (ISO), pt-PT.
 *
 * @var array<int, string>
 */
    public const WEEKDAYS = [1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo'];

/**
 * Short names of the weekdays (ISO), pt-PT.
 *
 * @var array<int, string>
 */
    public const SHORT_WEEKDAYS = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];

/**
 * Names of the weekdays in a sentence ("abre segunda-feira"), pt-PT.
 *
 * @var array<int, string>
 */
    private const WEEKDAYS_LOWER = [1 => 'segunda-feira', 2 => 'terça-feira', 3 => 'quarta-feira', 4 => 'quinta-feira', 5 => 'sexta-feira', 6 => 'sábado', 7 => 'domingo'];

/**
 * Schedule key.
 *
 * @var string
 */
    private string $_key;

/**
 * The week: ISO weekday => ranges.
 *
 * @var array<int, array<int, array{0: string, 1: string}>>
 */
    private array $_week;

/**
 * Free note (e.g. the winter hours).
 *
 * @var string|null
 */
    private ?string $_note;

/**
 * Holidays of the concelho.
 *
 * @var \App\Core\Calendar\HolidayCalendar
 */
    private HolidayCalendar $_holidays;

/**
 * Special days already read: date => row data, per range read.
 *
 * @var array<string, array{label: string, ranges: array}>|null
 */
    private ?array $_specialDays = null;

/**
 * Constructor.
 *
 * @param string $key Schedule key (JUNTA or cemetery()).
 * @param mixed $week Stored week (JSON string or array).
 * @param string|null $note Note.
 * @param \App\Core\Calendar\HolidayCalendar|null $holidays Holidays (another one in the tests).
 */
    public function __construct(string $key, mixed $week, ?string $note = null, ?HolidayCalendar $holidays = null) {
        $this->_key = $key;
        $this->_week = self::normalizeWeek($week);
        $this->_note = $note !== null && trim($note) !== '' ? trim($note) : null;
        $this->_holidays = $holidays ?? new HolidayCalendar();
    }

/**
 * Key of a cemetery's schedule.
 *
 * @param int $cemeteryId Cemetery.
 * @return string
 */
    public static function cemetery(int $cemeteryId): string {
        return 'cemetery-' . $cemeteryId;
    }

/**
 * A stored week as ISO weekday => ranges, keeping only valid ranges
 * (HH:MM, the end after the start), sorted.
 *
 * @param mixed $week JSON string or array.
 * @return array<int, array<int, array{0: string, 1: string}>>
 */
    public static function normalizeWeek(mixed $week): array {
        if (is_string($week)) {
            $week = json_decode($week, true);
        }
        $normalized = [];
        for ($weekday = 1; $weekday <= 7; $weekday++) {
            $ranges = is_array($week) ? ($week[(string)$weekday] ?? $week[$weekday] ?? []) : [];
            $normalized[$weekday] = self::normalizeRanges(is_array($ranges) ? $ranges : []);
        }

        return $normalized;
    }

/**
 * Valid ranges, sorted by start.
 *
 * @param array $ranges Ranges [opens, closes].
 * @return array<int, array{0: string, 1: string}>
 */
    public static function normalizeRanges(array $ranges): array {
        $valid = [];
        foreach ($ranges as $range) {
            if (!is_array($range) || count($range) < 2) {
                continue;
            }
            [$opens, $closes] = [substr(trim((string)$range[0]), 0, 5), substr(trim((string)$range[1]), 0, 5)];
            if (self::isTime($opens) && self::isTime($closes) && $opens < $closes) {
                $valid[] = [$opens, $closes];
            }
        }
        usort($valid, fn (array $first, array $second): int => strcmp($first[0], $second[0]));

        return array_slice($valid, 0, self::SLOTS);
    }

/**
 * Whether a value is a time HH:MM.
 *
 * @param string $value Value.
 * @return bool
 */
    public static function isTime(string $value): bool {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

/**
 * Schedule key.
 *
 * @return string
 */
    public function key(): string {
        return $this->_key;
    }

/**
 * The week.
 *
 * @return array<int, array<int, array{0: string, 1: string}>>
 */
    public function week(): array {
        return $this->_week;
    }

/**
 * The week as stored (JSON of ISO weekday => ranges).
 *
 * @return string
 */
    public function weekJson(): string {
        $week = [];
        foreach ($this->_week as $weekday => $ranges) {
            $week[(string)$weekday] = $ranges;
        }

        return (string)json_encode($week);
    }

/**
 * Note.
 *
 * @return string|null
 */
    public function note(): ?string {
        return $this->_note;
    }

/**
 * Whether the week has any hours (otherwise there is nothing to show).
 *
 * @return bool
 */
    public function isSet(): bool {
        foreach ($this->_week as $ranges) {
            if ($ranges !== []) {
                return true;
            }
        }

        return false;
    }

/**
 * What holds on a date: the ranges and why (a special day, a holiday, the
 * week).
 *
 * @param string $date Y-m-d.
 * @return array{date: string, ranges: array<int, array{0: string, 1: string}>, label: string|null, special: bool, holiday: bool}
 */
    public function day(string $date): array {
        $special = $this->_specialDaysFrom($date)[$date] ?? null;
        if ($special !== null) {
            return ['date' => $date, 'ranges' => $special['ranges'], 'label' => $special['label'], 'special' => true, 'holiday' => false];
        }
        if ($this->_holidays->isHoliday($date)) {
            return ['date' => $date, 'ranges' => [], 'label' => Holidays::nationalName($date) ?? 'Feriado municipal', 'special' => false, 'holiday' => true];
        }
        $weekday = (int)(new DateTimeImmutable($date))->format('N');

        return ['date' => $date, 'ranges' => $this->_week[$weekday], 'label' => null, 'special' => false, 'holiday' => false];
    }

/**
 * Whether it is open now, until when, and when it opens next.
 *
 * @param \DateTimeImmutable|null $now Now (any zone; read in the display zone).
 * @return array{open: bool, until: string|null, today: array, next: array{date: string, time: string, when: string}|null}
 */
    public function status(?DateTimeImmutable $now = null): array {
        $now = ($now ?? new DateTimeImmutable())->setTimezone(self::zone());
        $date = $now->format('Y-m-d');
        $time = $now->format('H:i');
        $today = $this->day($date);
        foreach ($today['ranges'] as [$opens, $closes]) {
            if ($time >= $opens && $time < $closes) {
                return ['open' => true, 'until' => $closes, 'today' => $today, 'next' => null];
            }
        }

        return ['open' => false, 'until' => null, 'today' => $today, 'next' => $this->_next($now)];
    }

/**
 * The state of the junta now, for the bar «agora» of every page: `open`
 * («Junta aberta · fecha às 12h30»), `closed` («Junta fechada · reabre às
 * 14h00», «abre amanhã às 9h00») or `closed_today` (no hours today: a
 * weekend, a holiday or a closure; «Junta encerrada hoje · reabre segunda-feira
 * às 9h00»). Holidays and special days count (day()). Null without hours.
 *
 * @param \DateTimeImmutable|null $now Now.
 * @return array{state: string, word: string, detail: string}|null
 */
    public function now(?DateTimeImmutable $now = null): ?array {
        if (!$this->isSet()) {
            return null;
        }
        $now = ($now ?? new DateTimeImmutable())->setTimezone(self::zone());
        $status = $this->status($now);
        if ($status['open']) {
            return ['state' => 'open', 'word' => 'aberta', 'detail' => 'fecha às ' . self::formatTime((string)$status['until'])];
        }
        $next = $status['next'];
        if ($status['today']['ranges'] === []) {
            return ['state' => 'closed_today', 'word' => 'encerrada hoje', 'detail' => $next === null ? '' : 'reabre ' . $next['when'] . ' às ' . self::formatTime($next['time'])];
        }
        if ($next === null) {
            return ['state' => 'closed', 'word' => 'fechada', 'detail' => ''];
        }
        if ($next['date'] === $now->format('Y-m-d')) {
            $openedToday = $now->format('H:i') > (string)$status['today']['ranges'][0][0];

            return ['state' => 'closed', 'word' => 'fechada', 'detail' => ($openedToday ? 'reabre' : 'abre') . ' às ' . self::formatTime($next['time'])];
        }

        return ['state' => 'closed', 'word' => 'fechada', 'detail' => 'abre ' . $next['when'] . ' às ' . self::formatTime($next['time'])];
    }

/**
 * What the public pages show (shared/_opening_hours.tpl): whether it is open
 * now, the week, the note and the days ahead whose hours are not the week's
 * (in date order, so today's, marked `today`, comes first).
 *
 * @param int $exceptionDays Days ahead for the exceptions (today included).
 * @param \DateTimeImmutable|null $now Now.
 * `headline` and `detail` are the status in two parts («Fechado agora.» and
 * «Abre amanhã às 9h00.», the cemeteries); `now` is now(), the words of the
 * bar «agora», which the junta's footer and contact page repeat («Junta
 * fechada · abre segunda-feira às 9h00»); the line of the week with today is
 * marked `today`.
 *
 * @return array{set: bool, open: bool, status: string, headline: string, detail: string, short: string, now: array|null, summary: array, note: string|null, exceptions: array<int, array{date: string, when: string, label: string, hours: string, today: bool}>}
 */
    public function display(int $exceptionDays = 14, ?DateTimeImmutable $now = null): array {
        $now = ($now ?? new DateTimeImmutable())->setTimezone(self::zone());
        if (!$this->isSet()) {
            return ['set' => false, 'open' => false, 'status' => '', 'headline' => '', 'detail' => '', 'short' => '', 'now' => null, 'summary' => [], 'note' => $this->_note, 'exceptions' => []];
        }
        $status = $this->status($now);
        if ($status['open']) {
            $text = 'Aberto agora, fecha às ' . self::formatTime((string)$status['until']) . '.';
            $short = 'Aberto até às ' . self::formatTime((string)$status['until']);
            $headline = 'Aberto agora.';
            $detail = 'Fecha às ' . self::formatTime((string)$status['until']) . '.';
        } else {
            $text = 'Fechado agora';
            $short = 'Fechado';
            if ($status['today']['ranges'] === [] && $status['today']['label'] !== null) {
                $text = 'Encerrado hoje (' . $status['today']['label'] . ')';
                $short = $text;
            }
            $headline = $text . '.';
            $detail = $status['next'] !== null ? 'Abre ' . $status['next']['when'] . ' às ' . self::formatTime($status['next']['time']) . '.' : '';
            $text .= $status['next'] !== null ? '. ' . $detail : '.';
            // The next opening only when it is short (today, tomorrow, a weekday);
            // a date further away stays in the footer.
            if ($status['next'] !== null && !str_contains($status['next']['when'], ',')) {
                $short .= ' · abre ' . $status['next']['when'] . ' às ' . self::formatTime($status['next']['time']);
            }
        }
        $exceptions = [];
        foreach ($this->exceptions($exceptionDays, $now) as $day) {
            $exceptions[] = [
                'date' => $day['date'],
                'when' => self::dateLabel($day['date']),
                'label' => (string)$day['label'],
                'hours' => self::formatRanges($day['ranges']),
                'today' => $day['date'] === $now->format('Y-m-d'),
            ];
        }

        $weekday = (int)$now->format('N');
        $summary = $this->summary();
        foreach ($this->_weekGroups() as $index => $group) {
            $summary[$index]['today'] = $weekday >= $group['from'] && $weekday <= $group['to'];
        }

        return ['set' => true, 'open' => $status['open'], 'status' => $text, 'headline' => $headline, 'detail' => $detail, 'short' => $short, 'now' => $this->now($now), 'summary' => $summary, 'note' => $this->_note, 'exceptions' => $exceptions];
    }

/**
 * The week in lines, consecutive equal days together: "Segunda a sexta",
 * "9h00–12h30 e 14h00–17h30".
 *
 * @return array<int, array{days: string, hours: string, closed: bool}>
 */
    public function summary(): array {
        $groups = $this->_weekGroups();
        $lines = [];
        foreach ($groups as $group) {
            $lines[] = ['days' => count($groups) === 1 ? 'Todos os dias' : self::daysLabel($group['from'], $group['to']),'hours' => self::formatRanges($group['ranges']), 'closed' => $group['ranges'] === []];
        }

        return $lines;
    }

/**
 * The week as groups of consecutive days with the same hours.
 *
 * @return array<int, array{from: int, to: int, ranges: array}>
 */
    private function _weekGroups(): array {
        $groups = [];
        foreach ($this->_week as $weekday => $ranges) {
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last]['ranges'] === $ranges) {
                $groups[$last]['to'] = $weekday;
                continue;
            }
            $groups[] = ['from' => $weekday, 'to' => $weekday, 'ranges' => $ranges];
        }

        return $groups;
    }

/**
 * The days from today on (for $days days) whose hours are not the week's:
 * the special days and the holidays that close an open day.
 *
 * @param int $days Days ahead (today included).
 * @param \DateTimeImmutable|null $today Today (the display zone's).
 * @return array<int, array{date: string, ranges: array, label: string|null, special: bool, holiday: bool}>
 */
    public function exceptions(int $days = 14, ?DateTimeImmutable $today = null): array {
        $day = ($today ?? new DateTimeImmutable('now', self::zone()))->setTimezone(self::zone())->setTime(0, 0);
        $exceptions = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $date = $day->modify('+' . $offset . ' days');
            $info = $this->day($date->format('Y-m-d'));
            if ($info['special'] || ($info['holiday'] && $this->_week[(int)$date->format('N')] !== [])) {
                $exceptions[] = $info;
            }
        }

        return $exceptions;
    }

/**
 * The special days of the next days, for the notice on the home page: today
 * and the following days ($days in all, so a day shows from a week before
 * until it ends). Only the special days that change something: a closure,
 * other hours, or opening on a holiday (a holiday alone is no notice: it is
 * in the footer). The days with the same reason and the same hours go
 * together, in date order; a closure says when it reopens (`reopens`).
 *
 * @param int $days Days ahead (today included).
 * @param \DateTimeImmutable|null $now Now.
 * @return array<int, array{dates: array<int, string>, when: string, label: string, hours: string, closed: bool, reopens: string|null}>
 */
    public function upcomingSpecialDays(int $days = 7, ?DateTimeImmutable $now = null): array {
        $today = ($now ?? new DateTimeImmutable('now', self::zone()))->setTimezone(self::zone())->setTime(0, 0);
        $groups = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $date = $today->modify('+' . $offset . ' days')->format('Y-m-d');
            $info = $this->day($date);
            if (!$info['special']) {
                continue;
            }
            $weekday = (int)(new DateTimeImmutable($date))->format('N');
            if ($info['ranges'] === $this->_week[$weekday] && !$this->_holidays->isHoliday($date)) {
                continue;
            }
            $key = $info['label'] . '|' . json_encode($info['ranges']);
            // A closure is one notice only while it stays closed (the weekend
            // between two closed days does not count): it reopens once.
            if ($info['ranges'] === [] && isset($groups[$key]) && $this->_opensBetween($today, end($groups[$key]['offsets']) + 1, $offset)) {
                $groups[$key . '|' . $offset] = $groups[$key];
                unset($groups[$key]);
            }
            if (!isset($groups[$key])) {
                $groups[$key] = ['dates' => [], 'offsets' => [], 'label' => (string)$info['label'], 'ranges' => $info['ranges']];
            }
            $groups[$key]['dates'][] = $date;
            $groups[$key]['offsets'][] = $offset;
        }
        uasort($groups, fn (array $first, array $second) => $first['offsets'][0] <=> $second['offsets'][0]);

        $notices = [];
        foreach ($groups as $group) {
            $closed = $group['ranges'] === [];
            $notices[] = [
                'dates' => $group['dates'],
                'when' => self::_datesLabel($group['dates'], $group['offsets']),
                'label' => $group['label'],
                'hours' => self::formatRanges($group['ranges']),
                'closed' => $closed,
                'reopens' => $closed ? $this->_reopens($today, (int)end($group['offsets'])) : null,
            ];
        }

        return $notices;
    }

/**
 * Whether it opens on any day between two offsets from today.
 *
 * @param \DateTimeImmutable $today Today, at midnight (display zone).
 * @param int $from First offset (included).
 * @param int $to Last offset (excluded).
 * @return bool
 */
    private function _opensBetween(DateTimeImmutable $today, int $from, int $to): bool {
        for ($offset = $from; $offset < $to; $offset++) {
            if ($this->day($today->modify('+' . $offset . ' days')->format('Y-m-d'))['ranges'] !== []) {
                return true;
            }
        }

        return false;
    }

/**
 * When it opens again after a closed day, within three weeks: "amanhã às
 * 9h00", "segunda-feira às 9h00", "terça-feira, 23 de dezembro às 9h00".
 *
 * @param \DateTimeImmutable $today Today, at midnight (display zone).
 * @param int $closedOffset Offset from today of the last closed day.
 * @return string|null
 */
    private function _reopens(DateTimeImmutable $today, int $closedOffset): ?string {
        for ($offset = $closedOffset + 1; $offset <= $closedOffset + 21; $offset++) {
            $date = $today->modify('+' . $offset . ' days');
            $ranges = $this->day($date->format('Y-m-d'))['ranges'];
            if ($ranges !== []) {
                return $this->_when($offset, $date) . ' às ' . self::formatTime($ranges[0][0]);
            }
        }

        return null;
    }

/**
 * Dates in a sentence, consecutive ones as a period: "Hoje, sexta-feira,
 * 4 de dezembro", "De segunda-feira, 7 de dezembro, a quarta-feira,
 * 9 de dezembro", "Sexta-feira, 4 de dezembro e segunda-feira, 7 de dezembro".
 *
 * @param array<int, string> $dates Dates (Y-m-d), in order.
 * @param array<int, int> $offsets Days from today of each date.
 * @return string
 */
    private static function _datesLabel(array $dates, array $offsets): string {
        $runs = [];
        foreach ($dates as $index => $date) {
            $last = count($runs) - 1;
            if ($last >= 0 && $offsets[$index] === $runs[$last]['to_offset'] + 1) {
                $runs[$last]['to'] = $date;
                $runs[$last]['to_offset'] = $offsets[$index];
                continue;
            }
            $runs[] = ['from' => $date, 'from_offset' => $offsets[$index], 'to' => $date, 'to_offset' => $offsets[$index]];
        }

        $parts = [];
        foreach ($runs as $run) {
            $from = self::dateLabel($run['from']);
            if ($run['from_offset'] === 0) {
                $from = 'hoje, ' . $from;
            } elseif ($run['from_offset'] === 1) {
                $from = 'amanhã, ' . $from;
            }
            $parts[] = $run['from'] === $run['to'] ? $from : 'de ' . $from . ', a ' . self::dateLabel($run['to']);
        }
        $last = array_pop($parts);
        $text = $parts === [] ? $last : implode('; ', $parts) . (count($parts) > 1 ? '; e ' : ' e ') . $last;

        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

/**
 * The special days of the schedule from a date on (the management list).
 *
 * @param string $from Y-m-d.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function specialDays(string $from): array {
        return TableRegistry::get('Hours.SpecialDays')->find()
            ->where(['SpecialDays.schedule_key' => $this->_key, 'SpecialDays.date >=' => $from])
            ->order(['SpecialDays.date' => 'ASC'])
            ->toArray();
    }

/**
 * A special day of the schedule.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity|null
 */
    public function specialDay(int $id): ?Entity {
        return TableRegistry::get('Hours.SpecialDays')->find()
            ->where(['SpecialDays.id' => $id, 'SpecialDays.schedule_key' => $this->_key])
            ->first();
    }

/**
 * Saves a special day: a date already listed gets the new name and hours
 * (one row per schedule and date).
 *
 * @param string $date Y-m-d.
 * @param string $label Name of the day.
 * @param array<int, array{0: string, 1: string}> $ranges Ranges ([] = closed).
 * @return bool
 */
    public function saveSpecialDay(string $date, string $label, array $ranges): bool {
        $table = TableRegistry::get('Hours.SpecialDays');
        $row = $table->find()->where(['SpecialDays.schedule_key' => $this->_key, 'SpecialDays.date' => $date])->first()
            ?? $table->newEntity(['schedule_key' => $this->_key, 'date' => $date]);
        $row->set('label', $label);
        $row->set('hours', self::normalizeRanges($ranges));
        $this->_specialDays = null;

        return (bool)$table->save($row);
    }

/**
 * Deletes a special day of the schedule.
 *
 * @param int $id Id.
 * @return bool Whether there was one.
 */
    public function deleteSpecialDay(int $id): bool {
        $this->_specialDays = null;

        return (int)TableRegistry::get('Hours.SpecialDays')->deleteAll(['id' => $id, 'schedule_key' => $this->_key]) > 0;
    }

/**
 * The holidays of the concelho from a date on, for a number of days, with
 * what holds on each (a special day may open it).
 *
 * @param string $from Y-m-d.
 * @param int $days Days.
 * @return array<int, array{date: string, ranges: array, label: string|null, special: bool, holiday: bool, name: string}>
 */
    public function holidaysAhead(string $from, int $days = 365): array {
        $start = new DateTimeImmutable($from);
        $end = $start->modify('+' . $days . ' days')->format('Y-m-d');
        $dates = [];
        for ($year = (int)$start->format('Y'); $year <= (int)substr($end, 0, 4); $year++) {
            foreach ($this->_holidays->holidays($year) as $date) {
                if ($date >= $from && $date < $end) {
                    $dates[] = $date;
                }
            }
        }
        sort($dates);
        $holidays = [];
        foreach (array_unique($dates) as $date) {
            $holidays[] = $this->day($date) + ['name' => Holidays::nationalName($date) ?? 'Feriado municipal'];
        }

        return $holidays;
    }

/**
 * Deletes the special days of a schedule (its owner was deleted).
 *
 * @param string $key Schedule key.
 * @return int Rows deleted.
 */
    public static function forget(string $key): int {
        return (int)TableRegistry::get('Hours.SpecialDays')->deleteAll(['schedule_key' => $key]);
    }

/**
 * The hours as schema.org structured data, for the JSON-LD of a place: the
 * week (weekdays with the same range together) and, in the next $days days,
 * the special days and the holidays that close an open day
 * (specialOpeningHoursSpecification: a closed day opens and closes at 00:00,
 * as schema.org says). Nothing when the week has no hours.
 *
 * @param int $days Days ahead for the exceptions (today included).
 * @param \DateTimeImmutable|null $today Today (the display zone's).
 * @return array<string, array<int, array<string, mixed>>>
 */
    public function schemaOrg(int $days = 30, ?DateTimeImmutable $today = null): array {
        if (!$this->isSet()) {
            return [];
        }
        $names = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $byRange = [];
        foreach ($this->_week as $weekday => $ranges) {
            foreach ($ranges as [$opens, $closes]) {
                $byRange[$opens . '-' . $closes] ??= ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => [], 'opens' => $opens, 'closes' => $closes];
                $byRange[$opens . '-' . $closes]['dayOfWeek'][] = 'https://schema.org/' . $names[$weekday];
            }
        }
        $data = ['openingHoursSpecification' => array_values($byRange)];

        $special = [];
        foreach ($this->exceptions($days, $today) as $day) {
            $ranges = $day['ranges'] === [] ? [['00:00', '00:00']] : $day['ranges'];
            foreach ($ranges as [$opens, $closes]) {
                $special[] = ['@type' => 'OpeningHoursSpecification', 'validFrom' => $day['date'], 'validThrough' => $day['date'], 'opens' => $opens, 'closes' => $closes];
            }
        }
        if ($special !== []) {
            $data['specialOpeningHoursSpecification'] = $special;
        }

        return $data;
    }

/**
 * JSON-LD of a place, ready for a <script type="application/ld+json"> (no
 * "</" can end the script early).
 *
 * @param array<string, mixed> $data The place (with @type).
 * @return string
 */
    public static function jsonLd(array $data): string {
        return (string)json_encode(['@context' => 'https://schema.org'] + array_filter($data, fn ($value) => $value !== null && $value !== '' && $value !== []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

/**
 * Ranges as people read them: "9h00–12h30 e 14h00–17h30", or "Encerrado".
 *
 * @param array $ranges Ranges.
 * @return string
 */
    public static function formatRanges(array $ranges): string {
        if ($ranges === []) {
            return 'Encerrado';
        }
        $parts = [];
        foreach ($ranges as [$opens, $closes]) {
            $parts[] = self::formatTime($opens) . '–' . self::formatTime($closes);
        }

        return implode(' e ', $parts);
    }

/**
 * A time as people read it: "09:00" => "9h00".
 *
 * @param string $time HH:MM.
 * @return string
 */
    public static function formatTime(string $time): string {
        [$hours, $minutes] = explode(':', $time) + [1 => '00'];

        return (int)$hours . 'h' . $minutes;
    }

/**
 * Name of a run of weekdays: "Sábado", "Sábado e domingo", "Segunda a sexta".
 *
 * @param int $from First ISO weekday.
 * @param int $to Last ISO weekday.
 * @return string
 */
    public static function daysLabel(int $from, int $to): string {
        if ($from === $to) {
            return self::WEEKDAYS[$from];
        }
        if ($to - $from === 1) {
            return self::WEEKDAYS[$from] . ' e ' . self::WEEKDAYS_LOWER[$to];
        }

        return self::_noun($from) . ' a ' . self::_noun($to, true);
    }

/**
 * Display time zone.
 *
 * @return \DateTimeZone
 */
    public static function zone(): DateTimeZone {
        return new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'));
    }

/**
 * Short noun of a weekday in a run ("Segunda", "sexta").
 *
 * @param int $weekday ISO weekday.
 * @param bool $lower In lower case.
 * @return string
 */
    private static function _noun(int $weekday, bool $lower = false): string {
        $noun = str_replace('-feira', '', self::WEEKDAYS[$weekday]);

        return $lower ? mb_strtolower($noun) : $noun;
    }

/**
 * The next opening after now, within three weeks.
 *
 * @param \DateTimeImmutable $now Now (display zone).
 * @return array{date: string, time: string, when: string}|null
 */
    private function _next(DateTimeImmutable $now): ?array {
        $time = $now->format('H:i');
        $midnight = $now->setTime(0, 0);
        for ($offset = 0; $offset < 21; $offset++) {
            $date = $midnight->modify('+' . $offset . ' days');
            foreach ($this->day($date->format('Y-m-d'))['ranges'] as [$opens]) {
                if ($offset > 0 || $opens > $time) {
                    return ['date' => $date->format('Y-m-d'), 'time' => $opens, 'when' => $this->_when($offset, $date)];
                }
            }
        }

        return null;
    }

/**
 * A day in a sentence: "hoje", "amanhã", "segunda-feira", "terça-feira, 23 de dezembro".
 *
 * @param int $offset Days from today.
 * @param \DateTimeImmutable $date Date.
 * @return string
 */
    private function _when(int $offset, DateTimeImmutable $date): string {
        return self::_dayWords($offset, $date);
    }

/**
 * A moment in a sentence, in the same words as the junta's state: "hoje às
 * 9h00", "amanhã às 9h00", "domingo às 9h00", "domingo, 20 de dezembro, às
 * 9h00" (a week or more ahead).
 *
 * @param \DateTimeImmutable $moment Moment (any zone; read in the display zone).
 * @param \DateTimeImmutable|null $now Now.
 * @return string
 */
    public static function momentWords(DateTimeImmutable $moment, ?DateTimeImmutable $now = null): string {
        $moment = $moment->setTimezone(self::zone());
        $today = ($now ?? new DateTimeImmutable())->setTimezone(self::zone())->setTime(0, 0);
        $day = $moment->setTime(0, 0);
        $offset = (int)round(($day->getTimestamp() - $today->getTimestamp()) / 86400);
        $words = self::_dayWords($offset, $day);
        $separator = $offset >= 7 || $offset < 0 ? ', às ' : ' às ';

        return $words . $separator . self::formatTime($moment->format('H:i'));
    }

/**
 * A day in a sentence (see _when()).
 *
 * @param int $offset Days from today.
 * @param \DateTimeImmutable $date Date.
 * @return string
 */
    private static function _dayWords(int $offset, DateTimeImmutable $date): string {
        if ($offset === 0) {
            return 'hoje';
        }
        if ($offset === 1) {
            return 'amanhã';
        }
        if ($offset > 1 && $offset < 7) {
            return self::WEEKDAYS_LOWER[(int)$date->format('N')];
        }

        return self::dateLabel($date->format('Y-m-d'));
    }

/**
 * A date in a sentence: "sexta-feira, 25 de dezembro" (with the year when
 * asked: "sexta-feira, 25 de dezembro de 2026").
 *
 * @param string $date Y-m-d.
 * @param bool $withYear With the year.
 * @return string
 */
    public static function dateLabel(string $date, bool $withYear = false): string {
        $day = new DateTimeImmutable($date);
        $months = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        $label = sprintf('%s, %d de %s', self::WEEKDAYS_LOWER[(int)$day->format('N')], (int)$day->format('j'), $months[(int)$day->format('n')]);

        return $withYear ? $label . ' de ' . $day->format('Y') : $label;
    }

/**
 * The special days of the schedule, read once (from a date on, for a year).
 *
 * @param string $date A date the caller needs (Y-m-d).
 * @return array<string, array{label: string, ranges: array}>
 */
    private function _specialDaysFrom(string $date): array {
        if ($this->_specialDays === null) {
            $this->_specialDays = [];
            $from = (new DateTimeImmutable('now', self::zone()))->modify('-1 day')->format('Y-m-d');
            foreach ($this->specialDays(min($from, $date)) as $row) {
                $this->_specialDays[(string)self::_date($row->date)] = ['label' => (string)$row->label, 'ranges' => self::normalizeRanges(is_string($row->hours) ? (array)json_decode($row->hours, true) : (array)$row->hours)];
            }
        }

        return $this->_specialDays;
    }

/**
 * A stored date as Y-m-d.
 *
 * @param mixed $value Date.
 * @return string
 */
    private static function _date(mixed $value): string {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return substr((string)$value, 0, 10);
    }

}
