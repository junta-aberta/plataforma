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
 * than seven top entries with "Início"); the core never depends on a module:
 * each module adds its entries to a group in its own bootstrap (`add()`, or
 * `addProvider()` for entries read from the database, such as the pages). Only
 * the entries of the enabled features of the tenant are shown, a group without
 * entries is left out, and a group with a single entry is a plain link.
 *
 * An entry may be the page of its section (`overview`: «Sobre a freguesia»,
 * «Todos os serviços»): it comes first, with a line under it, and it is where
 * the top entry links without JavaScript; a group without one links to its
 * page here (`/seccao/<slug>`, `Home::section()`). A submenu shows at most
 * MAX_ENTRIES; the others stay on the page of the section, and the management
 * area warns (`overflowing()`).
 */
class PublicMenu {

/**
 * Groups of the menu, in their order: key => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const GROUPS = [
        'freguesia' => 'A Freguesia',
        'junta' => 'A Junta',
        'services' => 'Serviços',
        'news' => 'Notícias e Agenda',
        'issues' => 'Ocorrências',
        'contact' => 'Contacto',
    ];

/**
 * The path of each group's own page (`/seccao/<slug>`): key => slug.
 *
 * @var array<string, string>
 */
    public const SLUGS = [
        'freguesia' => 'a-freguesia',
        'junta' => 'a-junta',
        'services' => 'servicos',
        'news' => 'noticias-e-agenda',
        'issues' => 'ocorrencias',
        'contact' => 'contacto',
    ];

/**
 * Maximum number of groups (top entries besides "Início").
 *
 * @var int
 */
    public const MAX_GROUPS = 6;

/**
 * Most entries in a submenu.
 *
 * @var int
 */
    public const MAX_ENTRIES = 8;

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
 * @param bool $overview Whether it is the page of the section («Todos os serviços»).
 * @return void
 */
    public static function add(string $group, string $feature, int $position, string $label, string $url, bool $overview = false): void {
        if (!Surfaces::admit($feature, Surfaces::MENU, $url)) {
            return;
        }
        self::addProvider($group, $feature, $position, fn (): array => [['label' => $label, 'url' => $url, 'overview' => $overview]]);
    }

/**
 * Adds entries a module reads when the menu is built (e.g. its published pages).
 *
 * @param string $group Key of GROUPS.
 * @param string $feature Feature that enables them.
 * @param int $position Order in the group (lower first).
 * @param \Closure $provider Returns a list of ['label' => ..., 'url' => ...,
 *   'overview' => bool (optional)] (only of the current tenant's public content).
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
 * Each group has `key`, `label`, `entries` (at most MAX_ENTRIES, each with
 * `label`, `url`, `current` and `overview`), `current` (one of its entries is
 * the page being shown), `url` (the path of its only entry, or null when it
 * opens a submenu) and `section_url` (where the top entry links without
 * JavaScript: the page of the section, or the group's page here).
 *
 * @param string $currentPath Path of the request (marks the current entry).
 * @return array<int, array{key: string, label: string, url: string|null, section_url: string, current: bool, entries: array<int, array{label: string, url: string, current: bool, overview: bool}>}>
 */
    public static function forCurrentTenant(string $currentPath = ''): array {
        $menu = [];
        foreach (self::_groups($currentPath) as $group) {
            $group['entries'] = array_slice($group['entries'], 0, self::MAX_ENTRIES);
            $menu[] = $group;
        }

        return $menu;
    }

/**
 * One group with all its entries (none left out): the page of the section
 * lists them.
 *
 * @param string $key Key of GROUPS.
 * @param string $currentPath Path of the request.
 * @return array|null The group (as in forCurrentTenant()), null without entries.
 */
    public static function group(string $key, string $currentPath = ''): ?array {
        foreach (self::_groups($currentPath) as $group) {
            if ($group['key'] === $key) {
                return $group;
            }
        }

        return null;
    }

/**
 * The other entries of a section (all of them, without the page of the
 * section itself), for the page of the section to list them.
 *
 * @param string $key Key of GROUPS.
 * @param string $currentPath Path of the request.
 * @return array<int, array{label: string, url: string, current: bool, overview: bool}>
 */
    public static function sectionEntries(string $key, string $currentPath = ''): array {
        $group = self::group($key, $currentPath);

        return $group === null ? [] : array_values(array_filter($group['entries'], fn (array $entry): bool => !$entry['overview']));
    }

/**
 * The groups with more than MAX_ENTRIES entries (for the warning of the
 * management area): `label`, `count` and `left_out` (the labels not shown).
 *
 * @return array<int, array{label: string, count: int, left_out: array<int, string>}>
 */
    public static function overflowing(): array {
        $overflowing = [];
        foreach (self::_groups('') as $group) {
            if (count($group['entries']) > self::MAX_ENTRIES) {
                $overflowing[] = [
                    'label' => $group['label'],
                    'count' => count($group['entries']),
                    'left_out' => array_column(array_slice($group['entries'], self::MAX_ENTRIES), 'label'),
                ];
            }
        }

        return $overflowing;
    }

/**
 * The groups of the current tenant with all their entries, the page of the
 * section first.
 *
 * @param string $currentPath Path of the request.
 * @return array<int, array>
 */
    private static function _groups(string $currentPath): array {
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
                    'overview' => !empty($entry['overview']),
                ];
            }
        }

        $groups = [];
        foreach ($grouped as $key => $entries) {
            if ($entries === []) {
                continue;
            }
            $overview = null;
            $others = [];
            foreach ($entries as $entry) {
                if ($entry['overview'] && $overview === null) {
                    $overview = $entry;
                } else {
                    $entry['overview'] = false;
                    $others[] = $entry;
                }
            }
            $entries = $overview === null ? $others : array_merge([$overview], $others);
            $groups[] = [
                'key' => $key,
                'label' => self::GROUPS[$key],
                'url' => count($entries) === 1 ? $entries[0]['url'] : null,
                'section_url' => $overview === null ? '/seccao/' . self::SLUGS[$key] : $overview['url'],
                'current' => in_array(true, array_column($entries, 'current'), true),
                'entries' => $entries,
            ];
        }

        return $groups;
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
