<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;

/**
 * Per-module permissions, assigned to each user and audited.
 *
 * Modules with sensitive data (e.g. acao_social) require an explicit
 * permission: being a staff member is not enough. Such a module always checks
 * Permissions::has(), never just the role.
 */
class Permissions {

/**
 * Whether the user has the permission in the module (current tenant).
 *
 * @param int $userId User.
 * @param string $module Module (e.g. acao_social).
 * @param string $permission Permission (e.g. view).
 * @return bool
 */
    public static function has(int $userId, string $module, string $permission): bool {
        return TableRegistry::get('Auth.UserPermissions')->exists([
            'UserPermissions.user_id' => $userId,
            'UserPermissions.module' => $module,
            'UserPermissions.permission' => $permission,
        ]);
    }

/**
 * Grants a permission (no effect if the user already has it).
 *
 * @param int $userId User.
 * @param string $module Module.
 * @param string $permission Permission.
 * @param \App\Core\Auth\Actor $actor Who grants it.
 * @return void
 * @throws \InvalidArgumentException Invalid module or permission name.
 */
    public static function grant(int $userId, string $module, string $permission, Actor $actor): void {
        self::_validate($module, $permission);
        if (self::has($userId, $module, $permission)) {
            return;
        }
        TableRegistry::get('Auth.UserPermissions')->save([
            'user_id' => $userId,
            'module' => $module,
            'permission' => $permission,
        ]);
        AuditLogger::event('auth.permission_granted', $actor, TenantContext::id(), 'Permission granted', [
            'user_id' => $userId,
            'module' => $module,
            'permission' => $permission,
        ]);
    }

/**
 * Revokes a permission (no effect if the user does not have it).
 *
 * @param int $userId User.
 * @param string $module Module.
 * @param string $permission Permission.
 * @param \App\Core\Auth\Actor $actor Who revokes it.
 * @return void
 * @throws \InvalidArgumentException Invalid module or permission name.
 */
    public static function revoke(int $userId, string $module, string $permission, Actor $actor): void {
        self::_validate($module, $permission);
        $deletedCount = TableRegistry::get('Auth.UserPermissions')->deleteAll([
            'user_id' => $userId,
            'module' => $module,
            'permission' => $permission,
        ]);
        if ($deletedCount > 0) {
            AuditLogger::event('auth.permission_revoked', $actor, TenantContext::id(), 'Permission revoked', [
                'user_id' => $userId,
                'module' => $module,
                'permission' => $permission,
            ]);
        }
    }

/**
 * Ensures simple module and permission names.
 *
 * @param string $module Module.
 * @param string $permission Permission.
 * @return void
 * @throws \InvalidArgumentException Invalid name.
 */
    private static function _validate(string $module, string $permission): void {
        foreach ([$module, $permission] as $name) {
            if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $name)) {
                throw new InvalidArgumentException(sprintf('Invalid module or permission name: %s', $name));
            }
        }
    }

}
