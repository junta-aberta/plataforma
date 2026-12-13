<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantContext;
use App\View\Helper\Content;
use Closure;
use DateTimeImmutable;
use LogicException;

/**
 * The notices of the next days, at the top of the home page, above the tasks
 * (Home/_notice_strip.tpl), and all of them on /proximos-avisos: what changes
 * the residents' days soon. One list, by start: the urgent notices, the
 * outages under way or about to start (the modules') and the junta's own
 * closures and other hours of the next week (the core's,
 * OpeningHours::upcomingSpecialDays()). The home page shows the first
 * STRIP_LIMIT and says how many there are.
 *
 * The core never depends on a module: each module registers its notices in its
 * own bootstrap (`NoticeStrip::register()`), with a provider that returns a
 * list of items, each with:
 * - `kind` (the label above: «Aviso urgente», «Corte de água») and `tone`
 *   (TONES: `urgent`, red, or `hours`, amber);
 * - `title` (the only link) and `url`;
 * - `starts_at` and `ends_at` (DateTimeInterface or "Y-m-d H:i:s" in UTC; a
 *   notice without a start is in force now and comes first) or, for whole
 *   days, `dates` (local "Y-m-d").
 */
class NoticeStrip {

/**
 * How many the home page shows.
 *
 * @var int
 */
    public const STRIP_LIMIT = 3;

/**
 * Tones of the label: the urgent notices and the outages in red, the junta's
 * hours in amber.
 *
 * @var array<int, string>
 */
    public const TONES = ['urgent', 'hours'];

/**
 * Days ahead of the junta's special days (today included).
 *
 * @var int
 */
    public const SPECIAL_DAYS = 7;

/**
 * Short months, as written in pt-PT.
 *
 * @var array<int, string>
 */
    private const MONTHS = [1 => 'jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

/**
 * Days of the week, in the short form of speech («Segunda», «Sábado»).
 *
 * @var array<int, string>
 */
    private const WEEKDAYS = [1 => 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the notices of a module.
 *
 * @param string $name Unique name (e.g. 'outages').
 * @param string $feature Feature that enables them.
 * @param \Closure $provider fn (): array, the items (see the class).
 * @return void
 */
    public static function register(string $name, string $feature, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::ALERTS, $name)) {
            return;
        }
        self::$_providers[$name] = ['feature' => $feature, 'provider' => $provider];
    }

/**
 * Every notice of the current tenant, by start (those without one first), each
 * with `when` («Amanhã, 12 dez., 9h00–13h00»).
 *
 * @param \DateTimeImmutable|null $now Now.
 * @return array<int, array{kind: string, tone: string, title: string, url: string, when: string, datetime: string|null, start: int}>
 * @throws \LogicException An item with an unknown tone.
 */
    public static function forCurrentTenant(?DateTimeImmutable $now = null): array {
        $now ??= new DateTimeImmutable();
        $items = self::_specialDays($now);
        foreach (self::$_providers as $name => $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach (($definition['provider'])() as $item) {
                $items[] = self::_normalise((string)$name, $item, $now);
            }
        }
        usort($items, fn (array $first, array $second) => $first['start'] <=> $second['start']);

        return $items;
    }

/**
 * What the home page shows: the first STRIP_LIMIT and the total. Null without
 * notices.
 *
 * @param \DateTimeImmutable|null $now Now.
 * @return array{items: array<int, array>, total: int, title: string}|null
 */
    public static function strip(?DateTimeImmutable $now = null): ?array {
        $items = self::forCurrentTenant($now);
        if ($items === []) {
            return null;
        }
        $total = count($items);

        return [
            'items' => array_slice($items, 0, self::STRIP_LIMIT),
            'total' => $total,
            'title' => $total === 1 ? '1 aviso para os próximos dias' : sprintf('%d avisos para os próximos dias', $total),
        ];
    }

/**
 * When, in short: «Hoje, 11 dez., 9h00–13h00», «Domingo, 13 dez., 9h00»,
 * «Sexta, 12 dez., 9h00 a domingo, 14 dez., 18h00»; under way, «Até amanhã,
 * 12 dez., 18h00» (today, «Até às 18h00»); without a start, «Em vigor».
 *
 * @param mixed $start Start (DateTimeInterface or "Y-m-d H:i:s" in UTC).
 * @param mixed $end End (idem), optional.
 * @param \DateTimeImmutable|null $now Now.
 * @return string
 */
    public static function when(mixed $start, mixed $end = null, ?DateTimeImmutable $now = null): string {
        $now = ($now ?? new DateTimeImmutable())->setTimezone(OpeningHours::zone());
        $from = Content::toDisplayTimezone($start);
        $until = Content::toDisplayTimezone($end);
        if ($from === null || $from <= $now) {
            if ($until === null) {
                return 'Em vigor';
            }
            if ($until->format('Y-m-d') === $now->format('Y-m-d')) {
                return 'Até às ' . self::_time($until);
            }

            return 'Até ' . self::_lowerFirst(self::_day($until, $now)) . ', ' . self::_time($until);
        }
        $text = self::_day($from, $now) . ', ' . self::_time($from);
        if ($until === null || $until <= $from) {
            return $text;
        }
        if ($until->format('Y-m-d') === $from->format('Y-m-d')) {
            return $text . '–' . self::_time($until);
        }

        return $text . ' a ' . self::_lowerFirst(self::_day($until, $now)) . ', ' . self::_time($until);
    }

/**
 * Whole days, in short: «Amanhã, 12 dez.», «De sexta, 12 dez., a domingo, 14
 * dez.» (consecutive), «Quarta, 24 dez., e sexta, 26 dez.».
 *
 * @param array<int, string> $dates Local dates ("Y-m-d"), in order.
 * @param \DateTimeImmutable|null $now Now.
 * @return string
 */
    public static function days(array $dates, ?DateTimeImmutable $now = null): string {
        $now = ($now ?? new DateTimeImmutable())->setTimezone(OpeningHours::zone());
        $days = array_map(fn (string $date) => new DateTimeImmutable($date, OpeningHours::zone()), array_values($dates));
        if (count($days) === 1) {
            return self::_day($days[0], $now);
        }
        $last = $days[count($days) - 1];
        if ((int)$days[0]->diff($last)->days === count($days) - 1) {
            return 'De ' . self::_lowerFirst(self::_day($days[0], $now)) . ', a ' . self::_lowerFirst(self::_day($last, $now));
        }
        $words = array_map(fn (DateTimeImmutable $day) => self::_lowerFirst(self::_day($day, $now)), $days);
        $words[0] = self::_day($days[0], $now);

        return implode(', ', array_slice($words, 0, -1)) . ', e ' . $words[count($words) - 1];
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

/**
 * The junta's closures and other hours of the next week, as notices: «Junta
 * encerrada» (with when it reopens) or «Horário alterado» (with the hours).
 *
 * @param \DateTimeImmutable $now Now.
 * @return array<int, array>
 */
    private static function _specialDays(DateTimeImmutable $now): array {
        $items = [];
        foreach (TenantContext::current()->openingHours()->upcomingSpecialDays(self::SPECIAL_DAYS, $now) as $day) {
            $when = self::days($day['dates'], $now);
            $title = $day['label'];
            if ($day['closed']) {
                $title .= $day['reopens'] ? '. Reabre ' . $day['reopens'] : '';
            } else {
                $when .= ', ' . $day['hours'];
            }
            $items[] = [
                'kind' => $day['closed'] ? 'Junta encerrada' : 'Horário alterado',
                'tone' => 'hours',
                'title' => $title,
                'url' => '#horario',
                'when' => $when,
                'datetime' => count($day['dates']) === 1 ? $day['dates'][0] : null,
                'start' => (new DateTimeImmutable($day['dates'][0], OpeningHours::zone()))->getTimestamp(),
            ];
        }

        return $items;
    }

/**
 * An item of a module with every key, checked.
 *
 * @param string $name Name of the provider.
 * @param array $item Item of the provider.
 * @param \DateTimeImmutable $now Now.
 * @return array
 * @throws \LogicException Unknown tone.
 */
    private static function _normalise(string $name, array $item, DateTimeImmutable $now): array {
        $tone = (string)($item['tone'] ?? 'urgent');
        if (!in_array($tone, self::TONES, true)) {
            throw new LogicException(sprintf('Unknown tone of the notices of %s: %s', $name, $tone));
        }
        $start = Content::toDisplayTimezone($item['starts_at'] ?? null);

        return [
            'kind' => (string)$item['kind'],
            'tone' => $tone,
            'title' => (string)$item['title'],
            'url' => (string)$item['url'],
            'when' => self::when($item['starts_at'] ?? null, $item['ends_at'] ?? null, $now),
            'datetime' => $start !== null && $start > $now ? $start->format('Y-m-d\TH:i:sP') : null,
            // In force without a start: before everything else.
            'start' => $start === null ? PHP_INT_MIN : $start->getTimestamp(),
        ];
    }

/**
 * A day: «Hoje, 11 dez.», «Amanhã, 12 dez.», «Domingo, 13 dez.» (with the
 * year when it is not this year's).
 *
 * @param \DateTimeImmutable $day The day (display zone).
 * @param \DateTimeImmutable $now Now (display zone).
 * @return string
 */
    private static function _day(DateTimeImmutable $day, DateTimeImmutable $now): string {
        $today = $now->format('Y-m-d');
        $date = $day->format('Y-m-d');
        if ($date === $today) {
            $name = 'Hoje';
        } elseif ($date === $now->modify('+1 day')->format('Y-m-d')) {
            $name = 'Amanhã';
        } else {
            $name = self::WEEKDAYS[(int)$day->format('N')];
        }
        $text = $name . ', ' . (int)$day->format('j') . ' ' . self::MONTHS[(int)$day->format('n')];
        if ($day->format('Y') !== $now->format('Y')) {
            $text .= ' ' . $day->format('Y');
        }

        return $text;
    }

/**
 * A time: «9h00».
 *
 * @param \DateTimeImmutable $moment The moment (display zone).
 * @return string
 */
    private static function _time(DateTimeImmutable $moment): string {
        return OpeningHours::formatTime($moment->format('H:i'));
    }

/**
 * The text with its first letter in lower case («amanhã», «domingo»).
 *
 * @param string $text Text.
 * @return string
 */
    private static function _lowerFirst(string $text): string {
        return mb_strtolower(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

}
