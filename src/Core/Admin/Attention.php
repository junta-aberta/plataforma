<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Admin;

use App\Core\Features\Features;
use Closure;

/**
 * "Precisa da sua atenção" on the home of the management area (/gestao): what
 * the junta should do soon, whatever module it comes from (notices about to
 * expire, documents still in draft, ...). The requests of the inbox are core
 * and shown by the dashboard itself.
 *
 * The core never depends on a module: each module registers a provider in its
 * bootstrap (`Attention::register()`), which returns null (nothing to do) or
 * an entry: `title` (e.g. "2 avisos expiram esta semana"), `icon` (one of
 * ICONS), optionally `text` (one line under the title), `url` and `link` (the
 * action, e.g. "Ver rascunhos") and `items` (a short list: `title`, `url` and
 * optionally `meta`). Only the providers of the enabled features run, by
 * position.
 */
class Attention {

/**
 * Icons an entry may use (drawn by Admin/Dashboard/_icon.tpl).
 *
 * @var array<int, string>
 */
    public const ICONS = ['document', 'notice', 'image', 'calendar'];

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'documents.drafts').
 * @param string $feature Feature that enables it.
 * @param int $position Order on the page (lower first).
 * @param \Closure $provider fn (): ?array, the entry or null.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * The entries of the current tenant, by position.
 *
 * @return array<int, array{title: string, icon: string, text: string|null, url: string|null, link: string|null, items: array<int, array{title: string, url: string, meta: string|null}>}>
 */
    public static function forCurrentTenant(): array {
        $providers = self::$_providers;
        uasort($providers, fn (array $first, array $second): int => $first['position'] <=> $second['position']);

        $entries = [];
        foreach ($providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            $entry = ($definition['provider'])();
            if ($entry === null) {
                continue;
            }
            $items = [];
            foreach ((array)($entry['items'] ?? []) as $item) {
                $items[] = [
                    'title' => (string)$item['title'],
                    'url' => (string)$item['url'],
                    'meta' => isset($item['meta']) && $item['meta'] !== '' ? (string)$item['meta'] : null,
                ];
            }
            $entries[] = [
                'title' => (string)$entry['title'],
                'icon' => in_array($entry['icon'] ?? '', self::ICONS, true) ? (string)$entry['icon'] : 'document',
                'text' => isset($entry['text']) && $entry['text'] !== '' ? (string)$entry['text'] : null,
                'url' => isset($entry['url']) ? (string)$entry['url'] : null,
                'link' => isset($entry['link']) ? (string)$entry['link'] : null,
                'items' => $items,
            ];
        }

        return $entries;
    }

/**
 * Forgets every provider (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
