<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use Closure;

/**
 * The «Destaque» place of the home page (Home/_featured.tpl), beside the news:
 * one content at a time, never a carousel. The first provider of an enabled
 * feature that returns an entry wins, by position: the highest of the active
 * highlights (module Highlights), else the news item marked «Destacar na
 * página inicial», else the latest news (module News).
 *
 * The core never depends on a module, and a module never uses another one's
 * classes: each module registers a provider in its bootstrap
 * (`FeaturedContent::register()`) that returns null (nothing) or the entry:
 * `title`, `url`, optionally `label` (the kicker, e.g. «Obras»), `subtitle`
 * (one sentence), `date` (shown under it), `external` (a link out of the
 * site), `row`, the content (with App\Core\Files\HasPhotosTrait), for its
 * cover, `key` (e.g. «news:12», so the news beside it leave it out) and `more`
 * (`url`, `label`: «Mais destaques (3)»).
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
        if (!Surfaces::admit($feature, Surfaces::HOME, $name)) {
            return;
        }
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * The featured content of the current tenant, or null.
 *
 * @return array{title: string, url: string, label: string|null, subtitle: string|null, date: mixed, external: bool, row: mixed, key: string|null, more: array{url: string, label: string}|null}|null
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
                'date' => $entry['date'] ?? null,
                'external' => (bool)($entry['external'] ?? false),
                'row' => $entry['row'] ?? null,
                'key' => isset($entry['key']) ? (string)$entry['key'] : null,
                'more' => isset($entry['more']) ? ['url' => (string)$entry['more']['url'], 'label' => (string)$entry['more']['label']] : null,
            ];
        }

        return null;
    }

}
