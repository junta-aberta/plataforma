<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use App\Core\Features\Features;
use Closure;
use DateTimeImmutable;

/**
 * What was published lately, by module, for the weekly newsletter («O que
 * aconteceu»): the news, the work of the junta.
 *
 * The core never depends on a module: each module with public content that
 * is news registers a provider in its bootstrap (`RecentContent::register()`),
 * which returns only what is public, published since the given moment (UTC):
 * `title`, `url` (a path), `date` and `summary` (plain text, optional). Only
 * the providers of the enabled features run.
 */
class RecentContent {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, label: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'news').
 * @param string $feature Feature that enables it.
 * @param int $position Order of the sections (lower first).
 * @param string $label Title of its section (pt-PT): «Notícias».
 * @param \Closure $provider fn (DateTimeImmutable $since, int $limit): array, the items.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, string $label, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'label' => $label, 'position' => $position, 'provider' => $provider];
    }

/**
 * The sections of the current tenant with something published since a
 * moment, in order: each with its `label` and `items`.
 *
 * @param \DateTimeImmutable $since Since (UTC).
 * @param int $limit Most items per section.
 * @return array<int, array{name: string, label: string, items: array<int, array{title: string, url: string, date: mixed, summary: string}>}>
 */
    public static function since(DateTimeImmutable $since, int $limit = 5): array {
        $providers = array_filter(self::$_providers, fn (array $definition) => Features::enabled($definition['feature']));
        uasort($providers, fn (array $first, array $second) => $first['position'] <=> $second['position']);
        $sections = [];
        foreach ($providers as $name => $definition) {
            $items = [];
            foreach (array_slice(($definition['provider'])($since, $limit), 0, $limit) as $item) {
                $items[] = [
                    'title' => (string)$item['title'],
                    'url' => (string)$item['url'],
                    'date' => $item['date'] ?? null,
                    'summary' => trim((string)($item['summary'] ?? '')),
                ];
            }
            if ($items !== []) {
                $sections[] = ['name' => (string)$name, 'label' => $definition['label'], 'items' => $items];
            }
        }

        return $sections;
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
