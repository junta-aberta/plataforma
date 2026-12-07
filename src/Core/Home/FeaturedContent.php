<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Features;
use Closure;

/**
 * Content of a module shown large at the top of "Em destaque" on the home page
 * (e.g. a news item marked "Destacar na página inicial"). The highlights
 * (module Highlights) show it in place of their own large one; the core never
 * depends on a module, and a module never uses another one's classes: each
 * module registers a provider in its bootstrap (`FeaturedContent::register()`)
 * that returns null (nothing marked) or the entry: `title`, `url`, optionally
 * `label` (the kicker, e.g. "Notícia") and `subtitle` (one sentence), and
 * `row`, the row with the image columns of the contents (image_path,
 * image_alt, ...; App\Core\Files\HasImageTrait), for the image. The first
 * provider of an enabled feature that returns an entry wins, by position.
 */
class FeaturedContent {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'news').
 * @param string $feature Feature that enables it.
 * @param int $position Order (lower first).
 * @param \Closure $provider fn (): ?array, the entry or null.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * Whether a provider of an enabled feature exists (e.g. to offer the option
 * in the form only when the highlights show it).
 *
 * @param string $name Provider.
 * @return bool
 */
    public static function has(string $name): bool {
        return isset(self::$_providers[$name]) && Features::enabled(self::$_providers[$name]['feature']);
    }

/**
 * The featured content of the current tenant, or null.
 *
 * @return array{title: string, url: string, label: string|null, subtitle: string|null, row: mixed}|null
 */
    public static function current(): ?array {
        $providers = self::$_providers;
        uasort($providers, fn (array $first, array $second): int => $first['position'] <=> $second['position']);
        foreach ($providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            $entry = ($definition['provider'])();
            if ($entry === null) {
                continue;
            }

            return [
                'title' => (string)$entry['title'],
                'url' => (string)$entry['url'],
                'label' => isset($entry['label']) && $entry['label'] !== '' ? (string)$entry['label'] : null,
                'subtitle' => isset($entry['subtitle']) && $entry['subtitle'] !== '' ? (string)$entry['subtitle'] : null,
                'row' => $entry['row'] ?? null,
            ];
        }

        return null;
    }

}
