<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Portability;

use App\Core\Auth\Permissions;

/**
 * Sensitive data in the export of a freguesia (TenantExport): a module whose
 * data only some accounts see (the acao social, the whistleblowing channel)
 * registers its tables here, in its bootstrap, with the permissions that open
 * them; the export of an account without any of them leaves those tables out,
 * with the reason in the manifest and in LEIA-ME.md, as it does with the
 * tables of the installation. The core never knows the modules: they come to it.
 */
final class ExportRestrictions {

/**
 * The registered restrictions: name => [module, permissions, tables, label].
 *
 * @var array<string, array{module: string, permissions: array<int, string>, tables: array<int, string>, label: string}>
 */
    private static array $_restrictions = [];

/**
 * Registers the tables of a module that go in an export only when who asked
 * for it has one of the permissions.
 *
 * @param string $module Module of the permissions (and the name of the restriction).
 * @param array<int, string> $permissions Any of them opens the tables.
 * @param array<int, string> $tables Tables.
 * @param string $label What they are, for the reason (pt-PT): «Os processos da ação social».
 * @return void
 */
    public static function register(string $module, array $permissions, array $tables, string $label): void {
        self::$_restrictions[$module] = ['module' => $module, 'permissions' => array_values($permissions), 'tables' => array_values($tables), 'label' => $label];
    }

/**
 * Every registered restriction.
 *
 * @return array<string, array{module: string, permissions: array<int, string>, tables: array<int, string>, label: string}>
 */
    public static function all(): array {
        return self::$_restrictions;
    }

/**
 * The tables an account cannot export, with the reason (pt-PT).
 *
 * @param int|null $userId Account that asked for the export (null: none, every restriction applies).
 * @return array<string, string> Table => reason.
 */
    public static function excludedFor(?int $userId): array {
        $excluded = [];
        foreach (self::$_restrictions as $restriction) {
            if ($userId !== null && self::_allowed($userId, $restriction)) {
                continue;
            }
            $reason = sprintf('%s: só entram na exportação pedida por quem tem a permissão deste módulo.', $restriction['label']);
            foreach ($restriction['tables'] as $table) {
                $excluded[$table] = $reason;
            }
        }

        return $excluded;
    }

/**
 * The labels of what an account cannot export (for the page of the export).
 *
 * @param int $userId Account.
 * @return array<int, string>
 */
    public static function missingLabels(int $userId): array {
        $labels = [];
        foreach (self::$_restrictions as $restriction) {
            if (!self::_allowed($userId, $restriction)) {
                $labels[] = $restriction['label'];
            }
        }

        return $labels;
    }

/**
 * Whether the account has one of the permissions of a restriction.
 *
 * @param int $userId Account.
 * @param array $restriction Restriction.
 * @return bool
 */
    private static function _allowed(int $userId, array $restriction): bool {
        foreach ($restriction['permissions'] as $permission) {
            if (Permissions::has($userId, $restriction['module'], $permission)) {
                return true;
            }
        }

        return false;
    }

}
