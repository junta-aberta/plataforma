<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Hours;

use DateTimeImmutable;

/**
 * The opening hours as the management forms send them, read and checked
 * (rules copied from aobalcao): a range is two times, both filled or both
 * empty (00:00 to 00:00 also counts as empty, as some phones cannot clear a
 * time field); it closes after it opens; the second does not overlap the
 * first.
 *
 * Plain forms written by the template (Admin/shared/_opening_hours.tpl), not
 * the form builder: the week is a grid of 28 time fields, a special day a
 * small form per listed day. Fields:
 * - the week: hours[<weekday>][<slot>][opens|closes], note;
 * - a special day: date (Y-m-d), label, closed (1), opens_<slot>, closes_<slot>.
 */
class HoursInput {

/**
 * Longest note.
 *
 * @var int
 */
    public const NOTE_LENGTH = 500;

/**
 * Longest name of a special day.
 *
 * @var int
 */
    public const LABEL_LENGTH = 150;

/**
 * The week sent by the form.
 *
 * @param array $data Request data.
 * @return array{week: array<int, array<int, array{0: string, 1: string}>>, note: string, values: array<int, array<int, array{opens: string, closes: string}>>, errors: array<string, string>}
 *   values: what was typed (to show the form again); errors: weekday or 'note' => message.
 */
    public static function week(array $data): array {
        $submitted = is_array($data['hours'] ?? null) ? $data['hours'] : [];
        $week = [];
        $values = [];
        $errors = [];
        for ($weekday = 1; $weekday <= 7; $weekday++) {
            $slots = [];
            for ($slot = 0; $slot < OpeningHours::SLOTS; $slot++) {
                $typed = $submitted[$weekday][$slot] ?? [];
                $slots[$slot] = [
                    'opens' => is_array($typed) ? self::_text($typed['opens'] ?? '') : '',
                    'closes' => is_array($typed) ? self::_text($typed['closes'] ?? '') : '',
                ];
            }
            $values[$weekday] = $slots;
            $result = self::ranges($slots);
            $week[$weekday] = $result['ranges'];
            if ($result['error'] !== null) {
                $errors[(string)$weekday] = $result['error'];
            }
        }
        $note = trim(self::_text($data['note'] ?? ''));
        if (mb_strlen($note) > self::NOTE_LENGTH) {
            $errors['note'] = sprintf('A nota tem no máximo %d caracteres.', self::NOTE_LENGTH);
        }

        return ['week' => $week, 'note' => $note, 'values' => $values, 'errors' => $errors];
    }

/**
 * The ranges of one day.
 *
 * @param array<int, array{opens: string, closes: string}> $slots What was typed in each slot.
 * @return array{ranges: array<int, array{0: string, 1: string}>, error: string|null}
 */
    public static function ranges(array $slots): array {
        $ranges = [];
        foreach ($slots as $slot) {
            $opens = substr(trim((string)($slot['opens'] ?? '')), 0, 5);
            $closes = substr(trim((string)($slot['closes'] ?? '')), 0, 5);
            if (($opens === '' && $closes === '') || ($opens === '00:00' && $closes === '00:00')) {
                continue;
            }
            if ($opens === '' || $closes === '') {
                return ['ranges' => [], 'error' => 'Escreva a hora a que abre e a hora a que fecha.'];
            }
            if (!OpeningHours::isTime($opens) || !OpeningHours::isTime($closes)) {
                return ['ranges' => [], 'error' => 'Escreva as horas assim: 09:00.'];
            }
            if ($closes <= $opens) {
                return ['ranges' => [], 'error' => 'A hora de fecho tem de ser depois da hora de abertura.'];
            }
            $ranges[] = [$opens, $closes];
        }
        usort($ranges, fn (array $first, array $second): int => strcmp($first[0], $second[0]));
        if (count($ranges) === 2 && $ranges[1][0] < $ranges[0][1]) {
            return ['ranges' => [], 'error' => 'Os dois períodos não se podem sobrepor.'];
        }

        return ['ranges' => $ranges, 'error' => null];
    }

/**
 * A special day sent by the form.
 *
 * @param array $data Request data.
 * @return array{date: string, label: string, closed: bool, ranges: array<int, array{0: string, 1: string}>, values: array<int, array{opens: string, closes: string}>, errors: array<string, string>}
 *   errors: 'date', 'label' or 'hours' => message.
 */
    public static function specialDay(array $data): array {
        $date = trim(self::_text($data['date'] ?? ''));
        $label = trim(self::_text($data['label'] ?? ''));
        $closed = self::_text($data['closed'] ?? '') === '1';
        $values = [];
        for ($slot = 0; $slot < OpeningHours::SLOTS; $slot++) {
            $values[$slot] = ['opens' => self::_text($data['opens_' . $slot] ?? ''), 'closes' => self::_text($data['closes_' . $slot] ?? '')];
        }

        $errors = [];
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $errors['date'] = 'Escolha o dia.';
        }
        if ($label === '') {
            $errors['label'] = 'Diga o que é este dia (por exemplo: Véspera de Natal).';
        } elseif (mb_strlen($label) > self::LABEL_LENGTH) {
            $errors['label'] = sprintf('No máximo %d caracteres.', self::LABEL_LENGTH);
        }
        $ranges = [];
        if (!$closed) {
            $result = self::ranges($values);
            $ranges = $result['ranges'];
            if ($result['error'] !== null) {
                $errors['hours'] = $result['error'];
            } elseif ($ranges === []) {
                $errors['hours'] = 'Escreva o horário deste dia ou marque «Fechado todo o dia».';
            }
        }

        return ['date' => $date, 'label' => $label, 'closed' => $closed, 'ranges' => $ranges, 'values' => $values, 'errors' => $errors];
    }

/**
 * A request value as text (a list, sent by hand, is nothing).
 *
 * @param mixed $value Value.
 * @return string
 */
    private static function _text(mixed $value): string {
        return is_scalar($value) ? (string)$value : '';
    }

}
