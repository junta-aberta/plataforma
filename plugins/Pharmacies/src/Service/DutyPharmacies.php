<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Service;

use App\Controller\WebApp;
use App\Core\Calendar\HolidayCalendar;
use App\Core\Calendar\Holidays;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Pharmacies\Model\Table\Pharmacies as PharmaciesTable;
use Pharmacies\Model\Table\PharmacyShifts;

/**
 * The pharmacies on duty, from the concelho's schedule entered by the junta.
 *
 * The pharmacy on duty now is the one whose shift [starts_at, ends_at)
 * contains this moment, never the one of the calendar date: at 3h00 on
 * Monday it is still Sunday's. A pharmacy can be in another freguesia; its
 * distance is a straight line from the junta (the point of the feature's
 * configuration, or the centre of the freguesia's map). The state of each
 * pharmacy (on duty, open, closed) uses the words of the junta's state
 * (App\Core\Hours\OpeningHours).
 */
class DutyPharmacies {

/**
 * Short names of the months, pt-PT.
 *
 * @var array<int, string>
 */
    private const SHORT_MONTHS = [1 => 'jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

/**
 * Names of the months, pt-PT.
 *
 * @var array<int, string>
 */
    private const MONTHS = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

/**
 * Mean radius of the Earth, in metres.
 *
 * @var float
 */
    private const EARTH_METRES = 6371008.8;

/**
 * Now.
 *
 * @var \DateTimeImmutable
 */
    private DateTimeImmutable $_now;

/**
 * Holidays of the concelho (one calendar for every pharmacy of a page).
 *
 * @var \App\Core\Calendar\HolidayCalendar
 */
    private HolidayCalendar $_holidays;

/**
 * Constructor.
 *
 * @param \DateTimeImmutable|null $now Now (null: self::now()).
 * @param \App\Core\Calendar\HolidayCalendar|null $holidays Holidays.
 */
    public function __construct(?DateTimeImmutable $now = null, ?HolidayCalendar $holidays = null) {
        $this->_now = $now ?? self::now();
        $this->_holidays = $holidays ?? new HolidayCalendar();
    }

/**
 * The moment the pages are made for: now, or the fixed moment of
 * Pharmacies.now (a date and time in the display zone), which only the tests
 * set.
 *
 * @return \DateTimeImmutable
 */
    public static function now(): DateTimeImmutable {
        $fixed = trim((string)Configure::read('Pharmacies.now'));

        return $fixed === '' ? new DateTimeImmutable() : new DateTimeImmutable($fixed, OpeningHours::zone());
    }

/**
 * The shifts going on now, each with its pharmacy: those of this freguesia
 * first, then the nearest.
 *
 * @return array<int, array{shift: \Nata\ORM\Entity, pharmacy: \Nata\ORM\Entity}>
 */
    public function current(): array {
        $rows = $this->_withPharmacies(TableRegistry::get('Pharmacies.PharmacyShifts')->at($this->_now));
        usort($rows, fn (array $first, array $second) => [$first['pharmacy']->inFreguesia() ? 0 : 1, $this->distance($first['pharmacy']) ?? PHP_INT_MAX] <=> [$second['pharmacy']->inFreguesia() ? 0 : 1, $this->distance($second['pharmacy']) ?? PHP_INT_MAX]);

        return $rows;
    }

/**
 * The shift going on and the next ones (the first $count that have not
 * ended), each with its pharmacy, whether it is going on and the holidays it
 * includes.
 *
 * @param int $count How many.
 * @return array<int, array{shift: \Nata\ORM\Entity, pharmacy: \Nata\ORM\Entity, current: bool, starts: \DateTimeImmutable, ends: \DateTimeImmutable, holidays: array<int, string>, note: string}>
 */
    public function ahead(int $count): array {
        $shifts = TableRegistry::get('Pharmacies.PharmacyShifts')->find('ahead', ['now' => $this->_now])->limit($count)->toArray();
        $rows = [];
        foreach ($this->_withPharmacies($shifts) as $row) {
            $starts = PharmacyShifts::moment($row['shift']->starts_at);
            $ends = PharmacyShifts::moment($row['shift']->ends_at);
            $holidays = $this->holidaysIn($starts, $ends);
            $rows[] = $row + [
                'current' => $starts <= $this->_now && $this->_now < $ends,
                'starts' => $starts,
                'ends' => $ends,
                'holidays' => $holidays,
                'note' => $holidays === [] ? '' : (count($holidays) === 1 ? 'Inclui o feriado de ' : 'Inclui os feriados de ') . implode(', ', $holidays),
            ];
        }

        return $rows;
    }

/**
 * Every pharmacy of this freguesia, each with its state now.
 *
 * @return array<int, array{pharmacy: \Nata\ORM\Entity, state: array|null, hours: array}>
 */
    public function ofFreguesia(): array {
        $onDuty = [];
        foreach ($this->current() as $row) {
            $onDuty[(int)$row['pharmacy']->id] = $row['shift'];
        }
        $rows = [];
        foreach (TableRegistry::get('Pharmacies.Pharmacies')->byId() as $id => $pharmacy) {
            if ($pharmacy->inFreguesia()) {
                $rows[] = ['pharmacy' => $pharmacy, 'state' => $this->state($pharmacy, $onDuty[$id] ?? null), 'hours' => $this->hours($pharmacy)];
            }
        }

        return $rows;
    }

/**
 * The state of a pharmacy now: `duty` («De serviço agora», «até domingo às
 * 9h00»), `open` («Aberta», «fecha às 19h30») or `closed` («Fechada», «abre
 * amanhã às 9h00»), or null without its opening hours.
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @param \Nata\ORM\Entity|null $shift Its shift going on now.
 * @return array{state: string, word: string, detail: string}|null
 */
    public function state(Entity $pharmacy, ?Entity $shift): ?array {
        if ($shift !== null) {
            return ['state' => 'duty', 'word' => 'De serviço agora', 'detail' => 'até ' . OpeningHours::momentWords(PharmacyShifts::moment($shift->ends_at), $this->_now)];
        }
        $now = PharmaciesTable::openingHours($pharmacy, $this->_holidays)->now($this->_now);
        if ($now === null) {
            return null;
        }
        if ($now['state'] === 'open') {
            return ['state' => 'open', 'word' => 'Aberta', 'detail' => $now['detail']];
        }

        return ['state' => 'closed', 'word' => 'Fechada', 'detail' => (string)preg_replace('/^reabre /', 'abre ', $now['detail'])];
    }

/**
 * The opening hours of a pharmacy as the page lists them: weekdays,
 * Saturday, Sunday and holidays («Só quando está de serviço» when closed).
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @return array<int, array{days: string, hours: string}>
 */
    public function hours(Entity $pharmacy): array {
        $hours = PharmaciesTable::openingHours($pharmacy, $this->_holidays);
        if (!$hours->isSet()) {
            return [];
        }
        $week = $hours->week();
        $sundayClosed = $week[7] === [];
        $groups = [];
        foreach ($week as $weekday => $ranges) {
            if ($weekday === 7 && $sundayClosed) {
                break;
            }
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last]['ranges'] === $ranges) {
                $groups[$last]['to'] = $weekday;
                continue;
            }
            $groups[] = ['from' => $weekday, 'to' => $weekday, 'ranges' => $ranges];
        }
        $lines = [];
        foreach ($groups as $group) {
            $lines[] = ['days' => OpeningHours::daysLabel($group['from'], $group['to']), 'hours' => $group['ranges'] === [] ? 'Encerrada' : OpeningHours::formatRanges($group['ranges'])];
        }
        $lines[] = ['days' => $sundayClosed ? 'Domingo e feriados' : 'Feriados', 'hours' => 'Só quando está de serviço'];

        return $lines;
    }

/**
 * The shift in one sentence: how long it is and its start and end
 * («Turno de uma semana: de hoje às 9h00 até domingo, 20 de dezembro, às
 * 9h00.»), then its note and the pharmacy's night note.
 *
 * @param \Nata\ORM\Entity $shift Shift.
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @return string
 */
    public function shiftSentence(Entity $shift, Entity $pharmacy): string {
        $starts = PharmacyShifts::moment($shift->starts_at);
        $ends = PharmacyShifts::moment($shift->ends_at);
        $hours = ($ends->getTimestamp() - $starts->getTimestamp()) / 3600;
        $length = match (true) {
            abs($hours - 24) < 1.5 => 'Turno de um dia',
            abs($hours - 168) < 1.5 => 'Turno de uma semana',
            abs($hours - 24 * round($hours / 24)) < 1.5 => sprintf('Turno de %d dias', (int)round($hours / 24)),
            default => 'Turno',
        };
        $sentences = [sprintf('%s: de %s até %s.', $length, OpeningHours::momentWords($starts, $this->_now), OpeningHours::momentWords($ends, $this->_now))];
        foreach ([$shift->notes, $pharmacy->night_note] as $note) {
            $note = trim((string)$note);
            if ($note !== '') {
                $sentences[] = rtrim($note, '.') . '.';
            }
        }

        return implode(' ', $sentences);
    }

/**
 * The days of a shift in a few words: «13 a 19 de dezembro», «28 de
 * dezembro a 3 de janeiro», «13 de dezembro» (the last day is the one before
 * the end when the shift ends in the morning).
 *
 * @param \DateTimeImmutable $starts Start.
 * @param \DateTimeImmutable $ends End.
 * @return string
 */
    public static function daysWords(DateTimeImmutable $starts, DateTimeImmutable $ends): string {
        $zone = OpeningHours::zone();
        $first = $starts->setTimezone($zone);
        $last = $ends->setTimezone($zone);
        if ($last->format('H:i') <= $first->format('H:i') && $last > $first) {
            $last = $last->modify('-1 day');
        }
        if ($first->format('Y-m-d') >= $last->format('Y-m-d')) {
            return self::_dayMonth($first);
        }
        if ($first->format('Y-m') === $last->format('Y-m')) {
            return sprintf('%d a %s', (int)$first->format('j'), self::_dayMonth($last));
        }

        return self::_dayMonth($first) . ' a ' . self::_dayMonth($last);
    }

/**
 * The holidays of the concelho in a window («25 dez. (Natal)»).
 *
 * @param \DateTimeImmutable $starts Start.
 * @param \DateTimeImmutable $ends End.
 * @return array<int, string>
 */
    public function holidaysIn(DateTimeImmutable $starts, DateTimeImmutable $ends): array {
        $zone = OpeningHours::zone();
        $day = $starts->setTimezone($zone)->setTime(0, 0);
        $last = $ends->setTimezone($zone);
        $found = [];
        for ($guard = 0; $day < $last && $guard < 62; $guard++) {
            $date = $day->format('Y-m-d');
            if ($this->_holidays->isHoliday($date)) {
                $found[] = sprintf('%d %s (%s)', (int)$day->format('j'), self::SHORT_MONTHS[(int)$day->format('n')], Holidays::nationalName($date) ?? 'feriado municipal');
            }
            $day = $day->modify('+1 day');
        }

        return $found;
    }

/**
 * The point of the junta, [latitude, longitude]: the one of the feature's
 * configuration (junta_latitude, junta_longitude), or the centre of the
 * freguesia's map, or null.
 *
 * @return array{0: float, 1: float}|null
 */
    public function juntaPoint(): ?array {
        $config = Features::config('pharmacies');
        $latitude = PharmaciesTable::coordinate($config['junta_latitude'] ?? null);
        $longitude = PharmaciesTable::coordinate($config['junta_longitude'] ?? null);
        if ($latitude !== null && $longitude !== null) {
            return [(float)$latitude, (float)$longitude];
        }
        $map = StreetMap::current();

        return $map === null ? null : [((float)$map->min_latitude + (float)$map->max_latitude) / 2, ((float)$map->min_longitude + (float)$map->max_longitude) / 2];
    }

/**
 * Distance in a straight line from the junta to a pharmacy, in metres, or
 * null without the two points.
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @return int|null
 */
    public function distance(Entity $pharmacy): ?int {
        $junta = $this->juntaPoint();
        $point = $pharmacy->point();
        if ($junta === null || $point === null) {
            return null;
        }

        return (int)round(self::metres($junta, $point));
    }

/**
 * Where a pharmacy is, from the junta: «Na freguesia, a 300 m da junta»,
 * «Em Airão Santa Maria, a 4,2 km da junta».
 *
 * @param \Nata\ORM\Entity $pharmacy Pharmacy.
 * @return string
 */
    public function where(Entity $pharmacy): string {
        $place = $pharmacy->inFreguesia() ? 'Na freguesia' : 'Em ' . trim((string)$pharmacy->freguesia);
        $metres = $this->distance($pharmacy);

        return $metres === null ? $place : $place . ', a ' . self::distanceWords($metres) . ' da junta';
    }

/**
 * A distance as people say it: metres below 1 km (to the 10 m), then
 * kilometres to 0,1 km («4,2 km»).
 *
 * @param int $metres Metres.
 * @return string
 */
    public static function distanceWords(int $metres): string {
        if ($metres < 995) {
            return max(10, (int)round($metres / 10) * 10) . ' m';
        }

        return str_replace('.', ',', sprintf('%.1F', round($metres / 1000, 1))) . ' km';
    }

/**
 * Great-circle distance between two points, in metres.
 *
 * @param array{0: float, 1: float} $from Latitude and longitude.
 * @param array{0: float, 1: float} $to Latitude and longitude.
 * @return float
 */
    public static function metres(array $from, array $to): float {
        $latitudeFrom = deg2rad($from[0]);
        $latitudeTo = deg2rad($to[0]);
        $latitudeDelta = $latitudeTo - $latitudeFrom;
        $longitudeDelta = deg2rad($to[1] - $from[1]);
        $haversine = sin($latitudeDelta / 2) ** 2 + cos($latitudeFrom) * cos($latitudeTo) * sin($longitudeDelta / 2) ** 2;

        return 2 * self::EARTH_METRES * asin(min(1.0, sqrt($haversine)));
    }

/**
 * The name of the freguesia without «Freguesia de» («Vale Exemplo»).
 *
 * @return string
 */
    public static function freguesiaName(): string {
        return WebApp::shortName((string)TenantContext::current()->name);
    }

/**
 * The day the schedule was last changed (a shift saved or imported), or null.
 *
 * @return string|null Y-m-d, local.
 */
    public function updatedOn(): ?string {
        $last = TableRegistry::get('Pharmacies.PharmacyShifts')->find()->order(['PharmacyShifts.updated' => 'DESC'])->first();
        if ($last === null || empty($last->updated)) {
            return null;
        }

        return PharmacyShifts::moment($last->updated)->setTimezone(OpeningHours::zone())->format('Y-m-d');
    }

/**
 * A date in words with the year («1 de dezembro de 2026»).
 *
 * @param string $date Y-m-d.
 * @return string
 */
    public static function dateWords(string $date): string {
        $day = new DateTimeImmutable($date, new DateTimeZone('UTC'));

        return sprintf('%d de %s de %s', (int)$day->format('j'), self::MONTHS[(int)$day->format('n')], $day->format('Y'));
    }

/**
 * Whether the schedule ends within $days days (or has ended): the moment
 * the last shift ends, or null when it does not (or there is no schedule).
 *
 * @param int $days Days.
 * @return \DateTimeImmutable|null
 */
    public function endsSoon(int $days): ?DateTimeImmutable {
        $end = TableRegistry::get('Pharmacies.PharmacyShifts')->lastEnd();
        if ($end === null || $end > $this->_now->modify(sprintf('+%d days', $days))) {
            return null;
        }

        return $end;
    }

/**
 * Where the schedule comes from.
 *
 * @return array{name: string, url: string}
 */
    public function source(): array {
        $config = Features::config('pharmacies');

        return ['name' => trim((string)($config['source_name'] ?? '')), 'url' => trim((string)($config['source_url'] ?? ''))];
    }

/**
 * «13 de dezembro».
 *
 * @param \DateTimeImmutable $day Day.
 * @return string
 */
    private static function _dayMonth(DateTimeImmutable $day): string {
        return sprintf('%d de %s', (int)$day->format('j'), self::MONTHS[(int)$day->format('n')]);
    }

/**
 * Pairs each shift with its pharmacy (a shift whose pharmacy is gone is left
 * out).
 *
 * @param array<int, \Nata\ORM\Entity> $shifts Shifts.
 * @return array<int, array{shift: \Nata\ORM\Entity, pharmacy: \Nata\ORM\Entity}>
 */
    private function _withPharmacies(array $shifts): array {
        if ($shifts === []) {
            return [];
        }
        $pharmacies = TableRegistry::get('Pharmacies.Pharmacies')->byId();
        $rows = [];
        foreach ($shifts as $shift) {
            if (isset($pharmacies[(int)$shift->pharmacy_id])) {
                $rows[] = ['shift' => $shift, 'pharmacy' => $pharmacies[(int)$shift->pharmacy_id]];
            }
        }

        return $rows;
    }

}
