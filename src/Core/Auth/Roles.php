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
 * Fixed roles of the users of a tenant. Every change is audited.
 *
 * A role is never enough for sensitive data (e.g. acao_social): those modules
 * also require a permission (Permissions).
 */
class Roles {

/**
 * Fregues (citizen account).
 *
 * @var string
 */
    public const FREGUES = 'fregues';

/**
 * Junta staff member.
 *
 * @var string
 */
    public const STAFF = 'staff';

/**
 * Member of the executivo.
 *
 * @var string
 */
    public const EXECUTIVO = 'executivo';

/**
 * Junta administrator (manages the accounts of their tenant).
 *
 * @var string
 */
    public const JUNTA_ADMIN = 'junta_admin';

/**
 * All roles.
 *
 * @var array<int, string>
 */
    public const ALL = [self::FREGUES, self::STAFF, self::EXECUTIVO, self::JUNTA_ADMIN];

/**
 * Roles with access to management (back office).
 *
 * @var array<int, string>
 */
    public const MANAGEMENT = [self::STAFF, self::EXECUTIVO, self::JUNTA_ADMIN];

/**
 * Name of each role shown in the interface (pt-PT).
 *
 * @var array<string, string>
 */
    public const LABELS = [
        self::FREGUES => 'Freguês',
        self::STAFF => 'Funcionário',
        self::EXECUTIVO => 'Executivo',
        self::JUNTA_ADMIN => 'Administrador da junta',
    ];

/**
 * Interface names (pt-PT) of a list of roles.
 *
 * @param array<int, string> $roles Roles.
 * @return array<int, string>
 */
    public static function labels(array $roles): array {
        return array_map(fn (string $role) => self::LABELS[$role] ?? $role, $roles);
    }

/**
 * Roles of a user of the current tenant.
 *
 * @param int $userId User.
 * @return array<int, string>
 */
    public static function forUser(int $userId): array {
        $rows = TableRegistry::get('Auth.UserRoles')->find()
            ->select(['UserRoles.role'])
            ->where(['UserRoles.user_id' => $userId])
            ->hydrate(false)
            ->toArray();

        return array_values(array_map(fn ($row) => (string)$row['role'], $rows));
    }

/**
 * Assigns a role (no effect if the user already has it).
 *
 * @param int $userId User.
 * @param string $role Role.
 * @param \App\Core\Auth\Actor $actor Who assigns it.
 * @return void
 * @throws \InvalidArgumentException Unknown role.
 */
    public static function assign(int $userId, string $role, Actor $actor): void {
        self::_validate($role);
        if (in_array($role, self::forUser($userId), true)) {
            return;
        }
        TableRegistry::get('Auth.UserRoles')->save(['user_id' => $userId, 'role' => $role]);
        AuditLogger::event('auth.role_assigned', $actor, TenantContext::id(), 'Role assigned', [
            'user_id' => $userId,
            'role' => $role,
        ]);
    }

/**
 * Revokes a role (no effect if the user does not have it).
 *
 * @param int $userId User.
 * @param string $role Role.
 * @param \App\Core\Auth\Actor $actor Who revokes it.
 * @return void
 * @throws \InvalidArgumentException Unknown role.
 */
    public static function revoke(int $userId, string $role, Actor $actor): void {
        self::_validate($role);
        $deletedCount = TableRegistry::get('Auth.UserRoles')->deleteAll(['user_id' => $userId, 'role' => $role]);
        if ($deletedCount > 0) {
            AuditLogger::event('auth.role_revoked', $actor, TenantContext::id(), 'Role revoked', [
                'user_id' => $userId,
                'role' => $role,
            ]);
        }
    }

/**
 * Ensures the role exists.
 *
 * @param string $role Role.
 * @return void
 * @throws \InvalidArgumentException Unknown role.
 */
    private static function _validate(string $role): void {
        if (!in_array($role, self::ALL, true)) {
            throw new InvalidArgumentException(sprintf('Unknown role: %s', $role));
        }
    }

}
