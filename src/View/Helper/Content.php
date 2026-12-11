<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\View\Helper;

use App\Core\Content\PhoneNumbers;
use App\Core\Content\RichText;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use IntlDateFormatter;
use Nata\Core\Configure;
use Nata\View\Helper;

/**
 * Display of the content of the modules: dates in pt-PT and plain text as
 * paragraphs.
 *
 * Datetimes are stored in UTC and shown in `Config.displayTimezone`.
 */
class Content extends Helper {

/**
 * ICU patterns of the date formats.
 *
 * @var array<string, string>
 */
    public const PATTERNS = [
        'date' => "d 'de' MMMM 'de' y",
        'datetime' => "d 'de' MMMM 'de' y', às' HH:mm",
        'time' => 'HH:mm',
        'weekday' => "EEEE, d 'de' MMMM",
        'weekdayYear' => "EEEE, d 'de' MMMM 'de' y",
        'weekdayOnly' => 'EEEE',
        // "6 de dezembro", "27 nov. 2026" and "18h00" (the home page).
        'dayMonth' => "d 'de' MMMM",
        'shortDate' => "d MMM y",
        'hour' => "H'h'mm",
        'day' => 'd',
        'month' => 'MMM',
        // "5 dez., 10h20" (the year only when it is not the current one: 'shortYear').
        'short' => "d MMM, HH'h'mm",
        'shortYear' => "d MMM y, HH'h'mm",
    ];

/**
 * Plain text as HTML paragraphs: escaped; a blank line separates paragraphs and
 * a single line break becomes <br>.
 *
 * Smarty: `{Content->paragraphs text=$item->body}`.
 *
 * @param array $params `text`, and `class` for the paragraphs (optional).
 * @return string HTML.
 */
    public function paragraphs(array $params): string {
        return self::toParagraphs((string)($params['text'] ?? ''), (string)($params['class'] ?? ''));
    }

/**
 * Formatted text (the text of the news, App\Core\Content\RichText), cleaned
 * again before it is printed; plain text of before becomes paragraphs.
 *
 * Smarty: `{Content->richText html=$item->body}`.
 *
 * @param array $params `html`.
 * @return string HTML.
 */
    public function richText(array $params): string {
        return RichText::clean((string)($params['html'] ?? ''));
    }

/**
 * A date in pt-PT, in the display timezone.
 *
 * Smarty: `{Content->date value=$item->published_at format='datetime'}`.
 *
 * @param array $params `value` (DateTimeInterface or "Y-m-d H:i:s" in UTC) and
 *   `format` (a key of PATTERNS, default 'date').
 * @return string Escaped text ('' without a value).
 */
    public function date(array $params): string {
        $formatted = self::format($params['value'] ?? null, (string)($params['format'] ?? 'date'));

        return htmlspecialchars($formatted, ENT_QUOTES, 'UTF-8');
    }

/**
 * Size of a file in pt-PT: "850 KB", "1,2 MB".
 *
 * Smarty: `{Content->fileSize bytes=$file->size}`.
 *
 * @param array $params `bytes`.
 * @return string Text.
 */
    public function fileSize(array $params): string {
        return self::formatBytes((int)($params['bytes'] ?? 0));
    }

/**
 * Type and size of a file: "PDF, 1,2 MB" (the type from the extension of the name).
 *
 * Smarty: `{Content->fileInfo name=$file->name bytes=$file->size}`.
 *
 * @param array $params `name` and `bytes`.
 * @return string Escaped text.
 */
    public function fileInfo(array $params): string {
        $extension = strtoupper((string)pathinfo((string)($params['name'] ?? ''), PATHINFO_EXTENSION));
        $size = self::formatBytes((int)($params['bytes'] ?? 0));

        return htmlspecialchars($extension === '' ? $size : $extension . ', ' . $size, ENT_QUOTES, 'UTF-8');
    }

/**
 * Size in bytes in pt-PT (decimal comma, KB below 1 MB, at least 1 KB).
 *
 * @param int $bytes Bytes.
 * @return string
 */
    public static function formatBytes(int $bytes): string {
        if ($bytes < 1000 * 1000) {
            return max(1, (int)round($bytes / 1000)) . ' KB';
        }

        return number_format($bytes / (1000 * 1000), 1, ',', '') . ' MB';
    }

/**
 * A period in pt-PT: "13 de dezembro de 2026, das 10:00 às 19:00" on one day,
 * "de 13 de dezembro de 2026, às 10:00, a 14 de dezembro de 2026, às 19:00"
 * across days, or just the start without an end.
 *
 * Smarty: `{Content->period start=$event->starts_at end=$event->ends_at}`.
 *
 * @param array $params `start` and `end` (optional).
 * @return string Escaped text.
 */
    public function period(array $params): string {
        return htmlspecialchars(self::formatPeriod($params['start'] ?? null, $params['end'] ?? null), ENT_QUOTES, 'UTF-8');
    }

/**
 * A period in pt-PT (see period()).
 *
 * @param mixed $start Start.
 * @param mixed $end End (null for none).
 * @return string Plain text.
 */
    public static function formatPeriod(mixed $start, mixed $end): string {
        $startDate = self::toDisplayTimezone($start);
        $endDate = self::toDisplayTimezone($end);
        if ($startDate === null) {
            return '';
        }
        if ($endDate === null || $endDate <= $startDate) {
            return self::format($startDate, 'datetime');
        }
        if ($startDate->format('Y-m-d') === $endDate->format('Y-m-d')) {
            return sprintf('%s, das %s às %s', self::format($startDate, 'date'), self::format($startDate, 'time'), self::format($endDate, 'time'));
        }

        return sprintf('de %s a %s', self::format($startDate, 'datetime'), self::format($endDate, 'datetime'));
    }

/**
 * Value for the datetime attribute of <time> (ISO 8601 with the offset).
 *
 * Smarty: `<time datetime="{Content->isoDate value=$event->starts_at}">`.
 *
 * @param array $params `value`.
 * @return string
 */
    public function isoDate(array $params): string {
        $date = self::toDisplayTimezone($params['value'] ?? null);

        return $date === null ? '' : $date->format(DateTimeInterface::ATOM);
    }

/**
 * Plain text as HTML paragraphs.
 *
 * @param string $text Plain text.
 * @param string $class Class of each paragraph ('' for none).
 * @return string HTML.
 */
    public static function toParagraphs(string $text, string $class = ''): string {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return '';
        }
        $classAttribute = $class === '' ? '' : ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"';
        $paragraphs = [];
        foreach (preg_split('/\n\s*\n/', $text) as $paragraph) {
            $paragraphs[] = '<p' . $classAttribute . '>' . nl2br(htmlspecialchars(trim($paragraph), ENT_QUOTES, 'UTF-8'), false) . '</p>';
        }

        return implode("\n", $paragraphs);
    }

/**
 * The day of the week and the times of a period, for a line beside a date in
 * evidence: "Domingo, 10:00–19:00", "Terça-feira, 09:00" (no end, or on
 * another day: only the start).
 *
 * Smarty: `{Content->dayTimes start=$item.starts_at end=$item.ends_at}`.
 *
 * @param array $params `start` and `end` (optional).
 * @return string Escaped text.
 */
    public function dayTimes(array $params): string {
        $start = self::toDisplayTimezone($params['start'] ?? null);
        if ($start === null) {
            return '';
        }
        $end = self::toDisplayTimezone($params['end'] ?? null);
        $weekday = self::format($start, 'weekdayOnly');
        $text = mb_strtoupper(mb_substr($weekday, 0, 1)) . mb_substr($weekday, 1) . ', ' . self::format($start, 'time');
        if ($end !== null && $end > $start && $end->format('Y-m-d') === $start->format('Y-m-d')) {
            $text .= '–' . self::format($end, 'time');
        }

        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

/**
 * Opening hours as text that never breaks inside an interval: each "9h00–12h30"
 * (or "9:00-12:30") is kept on one line; the text between them breaks normally.
 *
 * Smarty: `{Content->hours text=$line.hours}`.
 *
 * @param array $params `text`.
 * @return string HTML (escaped).
 */
    public function hours(array $params): string {
        $text = htmlspecialchars((string)($params['text'] ?? ''), ENT_QUOTES, 'UTF-8');

        return (string)preg_replace('/\d{1,2}(?:h|:)\d{2}\s*[–-]\s*\d{1,2}(?:h|:)\d{2}/u', '<span class="whitespace-nowrap">$0</span>', $text);
    }

/**
 * What a call to a Portuguese number costs, as the law asks to show next to
 * it: "(rede fixa nacional)", "(rede móvel nacional)", "(chamada gratuita)".
 *
 * Smarty: `{Content->phoneNote number=$tenant->phone}`.
 *
 * @param array $params `number`.
 * @return string Escaped text ('' when the kind is not known).
 */
    public function phoneNote(array $params): string {
        $note = PhoneNumbers::note((string)($params['number'] ?? ''));

        return $note === null ? '' : htmlspecialchars('(' . $note . ')', ENT_QUOTES, 'UTF-8');
    }

/**
 * Formats a date in pt-PT, in the display timezone.
 *
 * @param mixed $value DateTimeInterface or "Y-m-d H:i:s" in UTC.
 * @param string $format Key of PATTERNS.
 * @return string Plain text ('' without a value).
 */
    public static function format(mixed $value, string $format = 'date'): string {
        $date = self::toDisplayTimezone($value);
        if ($date === null) {
            return '';
        }
        if ($format === 'short' && $date->format('Y') !== (new DateTimeImmutable('now', $date->getTimezone()))->format('Y')) {
            $format = 'shortYear';
        }
        $formatter = new IntlDateFormatter('pt_PT', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $date->getTimezone(), IntlDateFormatter::GREGORIAN, self::PATTERNS[$format] ?? self::PATTERNS['date']);

        return (string)$formatter->format($date);
    }

/**
 * The date in the display timezone.
 *
 * @param mixed $value DateTimeInterface or "Y-m-d H:i:s" in UTC.
 * @return \DateTimeImmutable|null Null without a valid value.
 */
    public static function toDisplayTimezone(mixed $value): ?DateTimeImmutable {
        if ($value instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($value);
        } elseif (is_string($value) && trim($value) !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', trim($value), new DateTimeZone('UTC'))
                ?: DateTimeImmutable::createFromFormat('!Y-m-d', trim($value), new DateTimeZone('UTC'));
            if ($date === false) {
                return null;
            }
        } else {
            return null;
        }

        return $date->setTimezone(new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon')));
    }

}
