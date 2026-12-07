<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Calendar;

/**
 * Holidays computed here, without any service: the national holidays of
 * mainland Portugal (Código do Trabalho, art. 234.º, as in force since 2016)
 * and a municipal holiday from the tenant's settings. Used when Calendas is not
 * configured or does not answer; the regional holidays (Açores, Madeira) only
 * come from Calendas.
 */
class Holidays {

/**
 * Municipal holiday on Ascension Thursday (39 days after Easter).
 *
 * @var string
 */
    public const ASCENSION = 'easter+39';

/**
 * Municipal holiday on Easter Monday.
 *
 * @var string
 */
    public const EASTER_MONDAY = 'easter+1';

/**
 * Municipal holidays that move with Easter: stored rule => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const MOVABLE_MUNICIPAL = [
        self::ASCENSION => 'Quinta-feira de Ascensão',
        self::EASTER_MONDAY => 'Segunda-feira de Páscoa',
    ];

/**
 * National holidays of a year, as Y-m-d.
 *
 * @param int $year Year.
 * @return array<int, string>
 */
    public static function national(int $year): array {
        $easter = self::easter($year);
        $dates = [
            sprintf('%04d-01-01', $year),
            self::_offset($easter, -2),
            $easter,
            sprintf('%04d-04-25', $year),
            sprintf('%04d-05-01', $year),
            self::_offset($easter, 60),
            sprintf('%04d-06-10', $year),
            sprintf('%04d-08-15', $year),
            sprintf('%04d-10-05', $year),
            sprintf('%04d-11-01', $year),
            sprintf('%04d-12-01', $year),
            sprintf('%04d-12-08', $year),
            sprintf('%04d-12-25', $year),
        ];
        sort($dates);

        return $dates;
    }

/**
 * Date of a municipal holiday rule in a year: "MM-DD" (fixed) or a key of
 * MOVABLE_MUNICIPAL; null for an empty or unknown rule.
 *
 * @param string|null $rule Rule (tenants.municipal_holiday).
 * @param int $year Year.
 * @return string|null Y-m-d.
 */
    public static function municipal(?string $rule, int $year): ?string {
        $rule = trim((string)$rule);
        if (preg_match('/^easter\+(\d{1,2})$/', $rule, $match)) {
            return self::_offset(self::easter($year), (int)$match[1]);
        }
        if (preg_match('/^(\d{2})-(\d{2})$/', $rule, $match) && checkdate((int)$match[1], (int)$match[2], $year)) {
            return sprintf('%04d-%s-%s', $year, $match[1], $match[2]);
        }

        return null;
    }

/**
 * Name of a national holiday (pt-PT), or null for any other date (a
 * municipal or regional holiday is named by whoever shows it).
 *
 * @param string $date Y-m-d.
 * @return string|null
 */
    public static function nationalName(string $date): ?string {
        $year = (int)substr($date, 0, 4);
        $easter = self::easter($year);
        $names = [
            sprintf('%04d-01-01', $year) => 'Ano Novo',
            self::_offset($easter, -2) => 'Sexta-feira Santa',
            $easter => 'Páscoa',
            sprintf('%04d-04-25', $year) => 'Dia da Liberdade',
            sprintf('%04d-05-01', $year) => 'Dia do Trabalhador',
            self::_offset($easter, 60) => 'Corpo de Deus',
            sprintf('%04d-06-10', $year) => 'Dia de Portugal',
            sprintf('%04d-08-15', $year) => 'Assunção de Nossa Senhora',
            sprintf('%04d-10-05', $year) => 'Implantação da República',
            sprintf('%04d-11-01', $year) => 'Dia de Todos os Santos',
            sprintf('%04d-12-01', $year) => 'Restauração da Independência',
            sprintf('%04d-12-08', $year) => 'Imaculada Conceição',
            sprintf('%04d-12-25', $year) => 'Natal',
        ];

        return $names[$date] ?? null;
    }

/**
 * Whether a municipal holiday rule is valid.
 *
 * @param string $rule Rule.
 * @return bool
 */
    public static function isValidRule(string $rule): bool {
        if (isset(self::MOVABLE_MUNICIPAL[$rule])) {
            return true;
        }

        return preg_match('/^(\d{2})-(\d{2})$/', $rule, $match) === 1 && checkdate((int)$match[1], (int)$match[2], 2024);
    }

/**
 * Easter Sunday (Gregorian calendar; anonymous algorithm), as Y-m-d.
 *
 * @param int $year Year.
 * @return string
 */
    public static function easter(int $year): string {
        $golden = $year % 19;
        $century = intdiv($year, 100);
        $yearOfCentury = $year % 100;
        $leapCenturies = intdiv($century, 4);
        $centuryRemainder = $century % 4;
        $correction = intdiv($century + 8, 25);
        $moonCorrection = intdiv($century - $correction + 1, 3);
        $epact = (19 * $golden + $century - $leapCenturies - $moonCorrection + 15) % 30;
        $leapYears = intdiv($yearOfCentury, 4);
        $yearRemainder = $yearOfCentury % 4;
        $weekday = (32 + 2 * $centuryRemainder + 2 * $leapYears - $epact - $yearRemainder) % 7;
        $shift = intdiv($golden + 11 * $epact + 22 * $weekday, 451);
        $month = intdiv($epact + $weekday - 7 * $shift + 114, 31);
        $day = (($epact + $weekday - 7 * $shift + 114) % 31) + 1;

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

/**
 * A date plus some days, as Y-m-d.
 *
 * @param string $date Y-m-d.
 * @param int $days Days (negative goes back).
 * @return string
 */
    private static function _offset(string $date, int $days): string {
        return gmdate('Y-m-d', strtotime($date . ' 00:00:00 UTC') + $days * 86400);
    }

}
