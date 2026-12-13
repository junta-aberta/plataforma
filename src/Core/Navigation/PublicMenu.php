<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Navigation;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use Closure;
use LogicException;

/**
 * Main menu of the public site, grouped by subject (not by type of content).
 *
 * The groups are fixed here (at most MAX_GROUPS, so the menu never has more
 * than six top entries with "Início"); the core never depends on a module: each
 * module adds its entries to a group in its own bootstrap (`add()`, or
 * `addProvider()` for entries read from the database, such as the pages). Only
 * the entries of the enabled features of the tenant are shown, a group without
 * entries is left out, and a group with a single entry is a plain link.
 */
class PublicMenu {

/**
 * Groups of the menu, in their order: key => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const GROUPS = [
        'freguesia' => 'A Freguesia',
        'services' => 'Serviços',
        'news' => 'Notícias e Agenda',
        'issues' => 'Ocorrências',
        'contact' => 'Contacto',
    ];

/**
 * Maximum number of groups (top entries besides "Início").
 *
 * @var int
 */
    public const MAX_GROUPS = 5;

/**
 * Registered entries: list of definitions.
 *
 * @var array<int, array{group: string, feature: string, position: int, entries: \Closure}>
 */
    private static array $_entries = [];

/**
 * Adds an entry of a module to a group.
 *
 * @param string $group Key of GROUPS.
 * @param string $feature Feature that enables it.
 * @param int $position Order in the group (lower first).
 * @param string $label Label (pt-PT).
 * @param string $url Local path (e.g. '/noticias').
 * @return void
 */
    public static function add(string $group, string $feature, int $position, string $label, string $url): void {
        if (!Surfaces::admit($feature, Surfaces::MENU, $url)) {
            return;
        }
        self::addProvider($group, $feature, $position, fn (): array => [['label' => $label, 'url' => $url]]);
    }

/**
 * Adds entries a module reads when the menu is built (e.g. its published pages).
 *
 * @param string $group Key of GROUPS.
 * @param string $feature Feature that enables them.
 * @param int $position Order in the group (lower first).
 * @param \Closure $provider Returns a list of ['label' => ..., 'url' => ...]
 *   (only of the current tenant's public content).
 * @return void
 * @throws \LogicException Unknown group.
 */
    public static function addProvider(string $group, string $feature, int $position, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::MENU, $group)) {
            return;
        }
        if (!isset(self::GROUPS[$group])) {
            throw new LogicException(sprintf('Unknown public menu group: %s', $group));
        }
        self::$_entries[] = ['group' => $group, 'feature' => $feature, 'position' => $position, 'entries' => $provider];
    }

/**
 * Menu of the current tenant: the groups with entries, in order.
 *
 * Each group has `key`, `label`, `entries` (each with `label`, `url` and
 * `current`), `current` (one of its entries is the page being shown) and `url`
 * (the path of its only entry, or null when it opens a list).
 *
 * @param string $currentPath Path of the request (marks the current entry).
 * @return array<int, array{key: string, label: string, url: string|null, current: bool, entries: array<int, array{label: string, url: string, current: bool}>}>
 */
    public static function forCurrentTenant(string $currentPath = ''): array {
        $registered = self::$_entries;
        usort($registered, fn (array $first, array $second) => $first['position'] <=> $second['position']);

        $grouped = array_fill_keys(array_keys(self::GROUPS), []);
        foreach ($registered as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach (($definition['entries'])() as $entry) {
                $url = (string)$entry['url'];
                $grouped[$definition['group']][] = [
                    'label' => (string)$entry['label'],
                    'url' => $url,
                    'current' => self::isCurrent($url, $currentPath),
                ];
            }
        }

        $menu = [];
        foreach ($grouped as $key => $entries) {
            if ($entries === []) {
                continue;
            }
            $menu[] = [
                'key' => $key,
                'label' => self::GROUPS[$key],
                'url' => count($entries) === 1 ? $entries[0]['url'] : null,
                'current' => in_array(true, array_column($entries, 'current'), true),
                'entries' => $entries,
            ];
        }

        return $menu;
    }

/**
 * Whether a menu entry is the page being shown, or one inside it
 * ('/noticias' for '/noticias/feira-de-natal').
 *
 * @param string $url Path of the entry.
 * @param string $currentPath Path of the request.
 * @return bool
 */
    public static function isCurrent(string $url, string $currentPath): bool {
        if ($currentPath === '' || $url === '') {
            return false;
        }
        $currentPath = rtrim((string)parse_url($currentPath, PHP_URL_PATH), '/');
        $url = rtrim($url, '/');

        return $currentPath === $url || str_starts_with($currentPath, $url . '/');
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_entries = [];
    }

}
