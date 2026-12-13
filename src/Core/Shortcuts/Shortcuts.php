<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Shortcuts;

use App\Core\Features\Features;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * The «Criar» menu of the top bar of the management area: one entry per
 * enabled feature whose module registered one in its bootstrap
 * (`Features.adminShortcuts.<feature>`: `label`, «Nova notícia»; `url`, the
 * page to create it; `group`, a key of GROUPS, by default 'content'), in the
 * order of the features, in groups. The entry the account opened most in the
 * last Shortcuts.days days comes first, on its own, marked «a que mais usa».
 *
 * A use is counted when the account opens the page (Admin\App::beforeFilter,
 * record()), from the menu or from the «Novo …» button of a list: the modules
 * do not need to do anything.
 */
class Shortcuts {

/**
 * Groups of the menu: key => title.
 *
 * @var array<string, string>
 */
    public const GROUPS = [
        'content' => 'Conteúdos',
        'records' => 'Registos',
        'communication' => 'Comunicação',
    ];

/**
 * The entries of the enabled features, in the order of the features.
 *
 * @return array<string, array{feature: string, label: string, url: string, group: string}>
 */
    public static function enabled(): array {
        $registered = (array)Configure::read('Features.adminShortcuts');
        $entries = [];
        foreach (array_keys(Features::available()) as $feature) {
            if (!isset($registered[$feature]) || !Features::enabled($feature)) {
                continue;
            }
            $group = (string)($registered[$feature]['group'] ?? 'content');
            $entries[$feature] = [
                'feature' => $feature,
                'label' => (string)$registered[$feature]['label'],
                'url' => (string)$registered[$feature]['url'],
                'group' => isset(self::GROUPS[$group]) ? $group : 'content',
            ];
        }

        return $entries;
    }

/**
 * The menu of an account: the entry used most (null without uses) and the
 * groups with the other entries.
 *
 * @param int $userId Account.
 * @return array{top: array{feature: string, label: string, url: string, group: string}|null, groups: array<int, array{key: string, name: string, items: array<int, array{feature: string, label: string, url: string, group: string}>}>}
 */
    public static function menu(int $userId): array {
        $entries = self::enabled();
        $top = null;
        $feature = self::mostUsed($userId, array_keys($entries));
        if ($feature !== null) {
            $top = $entries[$feature];
            unset($entries[$feature]);
        }
        $groups = [];
        foreach (self::GROUPS as $key => $name) {
            $items = array_values(array_filter($entries, fn (array $entry): bool => $entry['group'] === $key));
            if ($items !== []) {
                $groups[] = ['key' => $key, 'name' => $name, 'items' => $items];
            }
        }

        return ['top' => $top, 'groups' => $groups];
    }

/**
 * The feature whose page the account opened most in the last Shortcuts.days
 * days (a tie: the most recent), among some.
 *
 * @param int $userId Account.
 * @param array<int, string> $features Features to consider.
 * @return string|null
 */
    public static function mostUsed(int $userId, array $features): ?string {
        if ($features === []) {
            return null;
        }
        $counts = [];
        $uses = TableRegistry::get('Shortcuts.ShortcutUses')->find()
            ->where(['ShortcutUses.user_id' => $userId, 'ShortcutUses.feature IN' => $features, 'ShortcutUses.created >=' => self::_since()])
            ->order(['ShortcutUses.created' => 'DESC', 'ShortcutUses.id' => 'DESC'])
            ->toArray();
        foreach ($uses as $use) {
            $counts[(string)$use->feature] = ($counts[(string)$use->feature] ?? 0) + 1;
        }
        if ($counts === []) {
            return null;
        }
        $best = max($counts);
        foreach ($counts as $feature => $count) {
            if ($count === $best) {
                return $feature;
            }
        }

        return null;
    }

/**
 * Counts a use when a path is the page of an entry (a GET of the management
 * area).
 *
 * @param int $userId Account.
 * @param string $path Path of the request.
 * @return bool Whether it was the page of an entry.
 */
    public static function record(int $userId, string $path): bool {
        foreach (self::enabled() as $feature => $entry) {
            if ($entry['url'] === $path) {
                $table = TableRegistry::get('Shortcuts.ShortcutUses');
                $table->save($table->newEntity(['user_id' => $userId, 'feature' => $feature]));

                return true;
            }
        }

        return false;
    }

/**
 * Deletes the uses older than Shortcuts.days days (retention_purge).
 *
 * @return int How many.
 */
    public static function purge(): int {
        return TableRegistry::get('Shortcuts.ShortcutUses')->deleteAll(['created <' => self::_since()]);
    }

/**
 * Start of the period that counts (UTC).
 *
 * @return string
 */
    private static function _since(): string {
        return gmdate('Y-m-d H:i:s', time() - (int)(Configure::read('Shortcuts.days') ?: 30) * 86400);
    }

}
