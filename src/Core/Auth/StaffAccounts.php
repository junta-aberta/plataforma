<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\AuditLogger;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Management accounts of a tenant, handled by its junta admin
 * (/gestao/utilizadores): one management role per account (staff, executivo
 * or junta_admin), the module permissions (Permissions.available) and whether
 * the account is active. Every change is audited (Roles, Permissions,
 * AuditLogger).
 *
 * An email that already has an account (e.g. a fregues) keeps it and gets the
 * management role; the fregues role stays.
 */
class StaffAccounts {

/**
 * Module permissions an account can be given: "module/permission" => label.
 * Each module declares its own (Permissions.available, in its bootstrap).
 *
 * @return array<string, string>
 */
    public static function availablePermissions(): array {
        return (array)Configure::read('Permissions.available');
    }

/**
 * Management role of an account (the highest one), or null.
 *
 * @param int $userId User.
 * @return string|null
 */
    public static function managementRole(int $userId): ?string {
        $roles = Roles::forUser($userId);
        foreach (array_reverse(Roles::MANAGEMENT) as $role) {
            if (in_array($role, $roles, true)) {
                return $role;
            }
        }

        return null;
    }

/**
 * Granted module permissions of an account, as "module/permission".
 *
 * @param int $userId User.
 * @return array<int, string>
 */
    public static function permissionsOf(int $userId): array {
        $granted = [];
        foreach (array_keys(self::availablePermissions()) as $key) {
            [$module, $permission] = explode('/', $key, 2);
            if (Permissions::has($userId, $module, $permission)) {
                $granted[] = $key;
            }
        }

        return $granted;
    }

/**
 * Accounts with a management role, by name.
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public static function all(): array {
        $userIds = [];
        foreach (TableRegistry::get('Auth.UserRoles')->find()->where(['UserRoles.role IN' => Roles::MANAGEMENT])->hydrate(false)->toArray() as $row) {
            $userIds[(int)$row['user_id']] = true;
        }
        if ($userIds === []) {
            return [];
        }

        return TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => array_keys($userIds)])->order(['Users.name' => 'ASC'])->toArray();
    }

/**
 * Creates a management account (or gives the role to the existing account of
 * the email) and emails the link to set the password.
 *
 * @param string $name Name.
 * @param string $email Email.
 * @param string $role Management role.
 * @param array<int, string> $permissions "module/permission" to grant.
 * @param \App\Core\Auth\Actor $actor Who does it: the junta admin, or a platform
 *   administrator (who invites the first admin of a freguesia).
 * @return array{user: \Nata\ORM\Entity, existing: bool} The account and whether it existed.
 * @throws \InvalidArgumentException Not a management role, or the email already has one.
 */
    public static function create(string $name, string $email, string $role, array $permissions, Actor $actor): array {
        self::_validateRole($role);
        $email = Email::normalize($email);
        $users = TableRegistry::get('Auth.Users');
        $user = $users->find()->where(['Users.email' => $email])->first();
        $existing = $user !== null;
        if ($existing && self::managementRole((int)$user->id) !== null) {
            throw new InvalidArgumentException('Esse email já tem uma conta de gestão.');
        }
        if (!$existing) {
            $user = $users->save(['email' => $email, 'name' => trim($name), 'active' => 1]);
            AuditLogger::event('auth.account_created', $actor, TenantContext::id(), 'Management account created', ['user_id' => (int)$user->id]);
        }
        Roles::assign((int)$user->id, $role, $actor);
        self::_setPermissions((int)$user->id, $permissions, $actor);

        $tenant = TenantContext::current();
        $button = null;
        if ($existing && $user->password_hash) {
            $paragraphs = [
                sprintf('Olá %s,', $user->name),
                sprintf('A sua conta no site da %s passou a ter acesso à gestão, como %s. Entre com a palavra-passe de sempre.', $tenant->name, mb_strtolower(Roles::LABELS[$role])),
            ];
            $button = ['label' => 'Entrar', 'url' => TenantMail::url('/entrar')];
        } else {
            $token = PasswordSetup::createToken((int)$user->id, $actor);
            $paragraphs = [
                sprintf('Olá %s,', trim($name)),
                sprintf('Foi criada uma conta para si na gestão do site da %s, como %s. Para entrar, escolha a sua palavra-passe:', $tenant->name, mb_strtolower(Roles::LABELS[$role])),
                sprintf('O link pode ser usado uma vez e é válido durante %d horas. Depois disso, peça um novo em «Criar conta ou recuperar o acesso».', intdiv((int)Configure::read('Login.tokenValiditySeconds'), 3600)),
            ];
            $button = ['label' => 'Escolher a palavra-passe', 'url' => TenantMail::url('/definir-palavra-passe/' . $token)];
        }
        TenantMail::send($email, 'Acesso à gestão do site', $paragraphs, $button);

        return ['user' => $user, 'existing' => $existing];
    }

/**
 * Changes the role, the permissions and the state of a management account.
 * Junta admins cannot demote nor deactivate themselves (the tenant would be
 * left without an admin).
 *
 * @param \Nata\ORM\Entity $user Account.
 * @param string $role Management role.
 * @param array<int, string> $permissions "module/permission" the account must have.
 * @param bool $active Whether it can log in.
 * @param \Nata\ORM\Entity $admin Junta admin who does it.
 * @return void
 * @throws \InvalidArgumentException Not a management role, or a change of the admin's own account that would lock it out.
 */
    public static function update(Entity $user, string $role, array $permissions, bool $active, Entity $admin): void {
        self::_validateRole($role);
        $isSelf = (int)$user->id === (int)$admin->id;
        if ($isSelf && ($role !== Roles::JUNTA_ADMIN || !$active)) {
            throw new InvalidArgumentException('Não pode tirar a si próprio o papel de administrador nem desativar a sua conta.');
        }
        $actor = Actor::user($admin);
        foreach (Roles::MANAGEMENT as $managementRole) {
            if ($managementRole !== $role) {
                Roles::revoke((int)$user->id, $managementRole, $actor);
            }
        }
        Roles::assign((int)$user->id, $role, $actor);
        self::_setPermissions((int)$user->id, $permissions, $actor);

        if ((bool)$user->active !== $active) {
            TableRegistry::get('Auth.Users')->updateAll(['active' => $active ? 1 : 0], ['id' => (int)$user->id]);
            AuditLogger::event($active ? 'auth.account_activated' : 'auth.account_deactivated', $actor, TenantContext::id(), $active ? 'Account activated' : 'Account deactivated', [
                'user_id' => (int)$user->id,
            ]);
        }
    }

/**
 * Leaves the account with exactly these permissions (of the available ones).
 *
 * @param int $userId User.
 * @param array<int, string> $permissions "module/permission".
 * @param \App\Core\Auth\Actor $actor Who does it.
 * @return void
 */
    private static function _setPermissions(int $userId, array $permissions, Actor $actor): void {
        foreach (array_keys(self::availablePermissions()) as $key) {
            [$module, $permission] = explode('/', $key, 2);
            if (in_array($key, $permissions, true)) {
                Permissions::grant($userId, $module, $permission, $actor);
            } else {
                Permissions::revoke($userId, $module, $permission, $actor);
            }
        }
    }

/**
 * Ensures the role is a management role.
 *
 * @param string $role Role.
 * @return void
 * @throws \InvalidArgumentException Otherwise.
 */
    private static function _validateRole(string $role): void {
        if (!in_array($role, Roles::MANAGEMENT, true)) {
            throw new InvalidArgumentException('Escolha um papel de gestão.');
        }
    }

}
