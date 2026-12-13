<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Admin;

use App\Core\Calendar\BusinessDays;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantContext;
use Closure;
use DateTimeImmutable;

/**
 * «Na junta» on the home of the management area: today and the next business
 * day, each with the opening hours of the junta (core) and what is marked for
 * it in the modules, by time: the appointments at the desk, the meetings, the
 * events of the agenda. Each module registers `DayAgenda::register(name,
 * feature, fn (string $date): array)`, which returns the entries of a local
 * day: `time` (H:i, local; null for all day), `title`, `url` and optionally
 * `note` (one line under the title).
 */
class DayAgenda {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'appointments').
 * @param string $feature Feature that enables it.
 * @param \Closure $provider fn (string $date): array, the entries of a local day (Y-m-d).
 * @return void
 */
    public static function register(string $name, string $feature, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'provider' => $provider];
    }

/**
 * Today and the next business day (when today is one, the one after it).
 *
 * @param \DateTimeImmutable|null $now Now (tests).
 * @return array<int, array{date: string, label: string, hours: string, entries: array<int, array{time: string|null, time_label: string|null, title: string, url: string, note: string|null}>}>
 */
    public static function days(?DateTimeImmutable $now = null): array {
        $now = ($now ?? new DateTimeImmutable())->setTimezone(OpeningHours::zone());
        $today = $now->format('Y-m-d');
        $next = (new BusinessDays())->add((new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d'), 0);

        return [self::_day($today, 'Hoje'), self::_day($next, self::_label($today, $next))];
    }

/**
 * Forgets every provider (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

/**
 * One day: the hours and the entries by time (all day first).
 *
 * @param string $date Y-m-d.
 * @param string $label «Hoje», «Amanhã, segunda-feira».
 * @return array{date: string, label: string, hours: string, entries: array<int, array{time: string|null, time_label: string|null, title: string, url: string, note: string|null}>}
 */
    private static function _day(string $date, string $label): array {
        $entries = [];
        foreach (self::$_providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach ((array)($definition['provider'])($date) as $entry) {
                $entries[] = [
                    'time' => isset($entry['time']) && $entry['time'] !== '' ? (string)$entry['time'] : null,
                    'time_label' => isset($entry['time']) && $entry['time'] !== '' ? OpeningHours::formatTime((string)$entry['time']) : null,
                    'title' => (string)$entry['title'],
                    'url' => (string)$entry['url'],
                    'note' => isset($entry['note']) && $entry['note'] !== '' ? (string)$entry['note'] : null,
                ];
            }
        }
        usort($entries, fn (array $one, array $other): int => [$one['time'] ?? '', $one['title']] <=> [$other['time'] ?? '', $other['title']]);

        return ['date' => $date, 'label' => $label, 'hours' => self::_hours($date), 'entries' => $entries];
    }

/**
 * The hours of the junta on a day, in a sentence: «Atendimento das 9h00 às
 * 12h30 e das 14h00 às 17h30», «Junta encerrada (Natal)», «Junta encerrada».
 *
 * @param string $date Y-m-d.
 * @return string
 */
    private static function _hours(string $date): string {
        $tenant = TenantContext::current();
        $hours = $tenant->openingHours();
        if (!$hours->isSet()) {
            return '';
        }
        $day = $hours->day($date);
        if ($day['ranges'] === []) {
            $weekday = OpeningHours::dateLabel($date);

            return $day['label'] !== null ? sprintf('Junta encerrada (%s).', $day['label']) : sprintf('Junta encerrada (%s).', explode(',', $weekday)[0]);
        }
        $parts = [];
        foreach ($day['ranges'] as $range) {
            $parts[] = sprintf('das %s às %s', OpeningHours::formatTime($range[0]), OpeningHours::formatTime($range[1]));
        }

        return 'Atendimento ' . implode(' e ', $parts) . ($day['label'] !== null ? sprintf(' (%s)', $day['label']) : '') . '.';
    }

/**
 * Name of the next business day: «Amanhã, segunda-feira» or «Terça-feira,
 * 15 de dezembro».
 *
 * @param string $today Y-m-d.
 * @param string $date Y-m-d.
 * @return string
 */
    private static function _label(string $today, string $date): string {
        $label = OpeningHours::dateLabel($date);
        if ((new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d') === $date) {
            return 'Amanhã, ' . explode(',', $label)[0];
        }

        return mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
    }

}
