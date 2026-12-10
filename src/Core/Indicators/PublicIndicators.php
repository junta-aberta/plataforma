<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Indicators;

use App\Core\Features\Features;
use Closure;
use DateTimeImmutable;

/**
 * Tables of the public indicators (/indicadores) that come from the modules
 * (e.g. the issues by category). The core never depends on a module: each
 * module registers a provider in its bootstrap (`PublicIndicators::register()`),
 * which returns, for a period, only counts (never who asked or what they
 * wrote): `title`, `columns` (the headings, the first one of the label) and
 * `rows` (a label and one number per other column), or null to leave it out.
 * Only the providers of the enabled features run, by position.
 */
class PublicIndicators {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'issues.categories').
 * @param string $feature Feature that enables it.
 * @param int $position Order on the page.
 * @param \Closure $provider fn (DateTimeImmutable $from, DateTimeImmutable $to): ?array, the table of the period.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * The tables of the current tenant for a period, by position.
 *
 * @param \DateTimeImmutable $from Start (included).
 * @param \DateTimeImmutable $to End (excluded).
 * @return array<int, array{name: string, title: string, columns: array<int, string>, rows: array<int, array<int, mixed>>}>
 */
    public static function forPeriod(DateTimeImmutable $from, DateTimeImmutable $to): array {
        $providers = self::$_providers;
        uasort($providers, fn (array $first, array $second): int => $first['position'] <=> $second['position']);
        $tables = [];
        foreach ($providers as $name => $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            $table = ($definition['provider'])($from, $to);
            if ($table === null || $table['rows'] === []) {
                continue;
            }
            $tables[] = ['name' => $name, 'title' => (string)$table['title'], 'columns' => array_values($table['columns']), 'rows' => array_values($table['rows'])];
        }

        return $tables;
    }

/**
 * Forgets the providers (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
