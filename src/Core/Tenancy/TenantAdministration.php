<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Auth\Roles;
use App\Core\Auth\StaffAccounts;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use InvalidArgumentException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Management of the freguesias by the platform (/freguesias of the platform host): what
 * only the platform decides (identification, domain, state, modules, the first
 * administrators) and what it needs to see (counts, accounts, activity).
 *
 * Every operation on the data of a freguesia goes through a GlobalAuthorization
 * (TenantContext::runAs() or withoutScoping()), so it is recorded in the
 * audit_log with the platform administrator who did it.
 */
final class TenantAdministration {

/**
 * Fields of a freguesia that the platform edits after creating it: its
 * identification. The junta edits its contacts, hours, colours and coat of arms
 * in /gestao/freguesia (the platform sets them only when it creates it); the
 * name belongs to both.
 *
 * @var array<int, string>
 */
    public const PLATFORM_FIELDS = ['name', 'slug', 'domain', 'concelho', 'distrito', 'concelho_code'];

/**
 * Optional fields of PLATFORM_FIELDS (cleared when left empty).
 *
 * @var array<int, string>
 */
    public const OPTIONAL_FIELDS = ['concelho', 'distrito', 'concelho_code'];

/**
 * Actions of the audit_log that only say a global block ran (reading the data
 * of a freguesia, the counts of the list): left out of the activity summaries,
 * shown in the audit page.
 *
 * @var array<int, string>
 */
    public const ACCESS_ACTIONS = ['tenancy.run_as', 'tenancy.without_scoping'];

/**
 * Counts of every freguesia for the list: enabled modules, management accounts
 * and junta admins (one global block for all, recorded in the audit_log). A
 * freguesia without rows has none of them.
 *
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @return array<int, array{features: int, accounts: int, admins: int}> Tenant id => counts.
 */
    public static function counts(GlobalAuthorization $authorization): array {
        return TenantContext::withoutScoping($authorization, 'Lista das freguesias: contagens de módulos e de contas de gestão', function (): array {
            $counts = [];
            $features = TableRegistry::get('Features.TenantFeatures');
            $query = $features->find();
            $query->select(['TenantFeatures.tenant_id', 'total' => $query->func()->count('*')])
                ->where(['TenantFeatures.enabled' => 1])
                ->groupBy(['TenantFeatures.tenant_id']);
            foreach ($query->hydrate(false)->toArray() as $row) {
                $counts[(int)$row['tenant_id']]['features'] = (int)$row['total'];
            }
            $roles = TableRegistry::get('Auth.UserRoles');
            foreach (['accounts' => Roles::MANAGEMENT, 'admins' => [Roles::JUNTA_ADMIN]] as $key => $roleList) {
                $query = $roles->find();
                $query->select(['UserRoles.tenant_id', 'total' => $query->func()->count('DISTINCT UserRoles.user_id')])
                    ->where(['UserRoles.role IN' => $roleList])
                    ->groupBy(['UserRoles.tenant_id']);
                foreach ($query->hydrate(false)->toArray() as $row) {
                    $counts[(int)$row['tenant_id']][$key] = (int)$row['total'];
                }
            }

            return array_map(fn (array $count) => $count + ['features' => 0, 'accounts' => 0, 'admins' => 0], $counts);
        });
    }

/**
 * What the page of a freguesia shows: its modules and its management accounts.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @return array{features: array<string, bool>, accounts: array<int, array{name: string, email: string, role: string, role_label: string, active: bool, password: bool}>}
 */
    public static function details(Tenant $tenant, GlobalAuthorization $authorization): array {
        return TenantContext::runAs($tenant, $authorization, 'Página da freguesia na administração da plataforma', function (): array {
            $accounts = [];
            foreach (StaffAccounts::all() as $user) {
                $role = (string)StaffAccounts::managementRole((int)$user->id);
                $accounts[] = [
                    'name' => (string)$user->name,
                    'email' => (string)$user->email,
                    'role' => $role,
                    'role_label' => Roles::LABELS[$role] ?? '',
                    'active' => (bool)$user->active,
                    'password' => (string)$user->password_hash !== '',
                ];
            }

            return ['features' => Features::map(), 'accounts' => $accounts];
        });
    }

/**
 * Changes the identification of a freguesia (PLATFORM_FIELDS). The slug and the
 * domain stay unique; an optional field left empty is cleared.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param array $data Fields of PLATFORM_FIELDS.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @return \App\Core\Tenancy\Model\Entity\Tenant The freguesia as saved.
 * @throws \InvalidArgumentException Invalid data, or a slug/domain of another freguesia (pt-PT).
 */
    public static function update(Tenant $tenant, array $data, GlobalAuthorization $authorization): Tenant {
        $data = array_intersect_key($data, array_flip(self::PLATFORM_FIELDS));
        $data = array_intersect_key(TenantCreator::validate($data), array_flip(self::PLATFORM_FIELDS));
        foreach (self::OPTIONAL_FIELDS as $field) {
            $value = trim((string)($data[$field] ?? ''));
            $data[$field] = $value === '' ? null : $value;
        }
        $tenants = TableRegistry::get('Tenancy.Tenants');
        if ($tenants->exists(['Tenants.slug' => $data['slug'], 'Tenants.id !=' => $tenant->id])) {
            throw new InvalidArgumentException(sprintf('O slug «%s» já é de outra freguesia.', $data['slug']));
        }
        if ($tenants->exists(['Tenants.domain' => $data['domain'], 'Tenants.id !=' => $tenant->id])) {
            throw new InvalidArgumentException(sprintf('O domínio «%s» já é de outra freguesia.', $data['domain']));
        }
        $changed = [];
        foreach ($data as $field => $value) {
            if ((string)$tenant->get($field) !== (string)$value) {
                $changed[$field] = $value;
            }
        }
        if ($changed === []) {
            return $tenant;
        }
        $tenants->updateAll($changed, ['id' => (int)$tenant->id]);
        $auditId = AuditLogger::record('tenancy.tenant_updated', $authorization, 'Dados da freguesia alterados: ' . implode(', ', array_keys($changed)), (int)$tenant->id);
        AuditLogger::finish($auditId, ['update tenants']);

        return $tenants->get($tenant->id);
    }

/**
 * Activates or deactivates a freguesia: a deactivated one has no site nor
 * management (its host answers as unknown), but keeps all its data.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param bool $active New state.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @return void
 */
    public static function setActive(Tenant $tenant, bool $active, GlobalAuthorization $authorization): void {
        TableRegistry::get('Tenancy.Tenants')->updateAll(['active' => (int)$active], ['id' => (int)$tenant->id]);
        $auditId = AuditLogger::record($active ? 'tenancy.tenant_activated' : 'tenancy.tenant_deactivated', $authorization, $active ? 'Freguesia ativada' : 'Freguesia desativada', (int)$tenant->id);
        AuditLogger::finish($auditId, ['update tenants']);
    }

/**
 * Enables exactly the given modules of a freguesia (the others are disabled).
 * A change is recorded in the audit_log with the names of the modules.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param array<int, string> $enabled Features to enable (keys of Features::available()).
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @return array{on: array<int, string>, off: array<int, string>} What changed.
 * @throws \InvalidArgumentException An unknown feature.
 */
    public static function setFeatures(Tenant $tenant, array $enabled, GlobalAuthorization $authorization): array {
        $available = Features::available();
        foreach ($enabled as $feature) {
            if (!isset($available[$feature])) {
                throw new InvalidArgumentException(sprintf('Módulo desconhecido: %s', $feature));
            }
        }

        $changes = TenantContext::runAs($tenant, $authorization, 'Módulos da freguesia alterados', function () use ($available, $enabled): array {
            $current = Features::map();
            $changes = ['on' => [], 'off' => []];
            foreach (array_keys($available) as $feature) {
                $wanted = in_array($feature, $enabled, true);
                if ($wanted !== (bool)($current[$feature] ?? false)) {
                    Features::set($feature, $wanted);
                    $changes[$wanted ? 'on' : 'off'][] = $feature;
                }
            }

            return $changes;
        });
        if ($changes['on'] !== [] || $changes['off'] !== []) {
            $auditId = AuditLogger::record('tenancy.features_changed', $authorization, self::describeFeatureChanges($changes), (int)$tenant->id);
            AuditLogger::finish($auditId, ['update tenant_features']);
        }

        return $changes;
    }

/**
 * A change of modules in words: "Ativados: Notícias, Agenda. Desativados: Ruas."
 *
 * @param array{on: array<int, string>, off: array<int, string>} $changes What changed.
 * @return string Empty without changes.
 */
    public static function describeFeatureChanges(array $changes): string {
        $available = Features::available();
        $names = fn (array $features): string => implode(', ', array_map(fn (string $feature) => $available[$feature] ?? $feature, $features));
        $parts = [];
        if ($changes['on'] !== []) {
            $parts[] = 'Ativados: ' . $names($changes['on']) . '.';
        }
        if ($changes['off'] !== []) {
            $parts[] = 'Desativados: ' . $names($changes['off']) . '.';
        }

        return implode(' ', $parts);
    }

/**
 * Invites a management account of a freguesia (usually its first junta admin):
 * creates it, or gives the role to the account of the email, and emails it the
 * link to set the password (sent from the freguesia, with its name).
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $name Name.
 * @param string $email Email.
 * @param string $role Management role (Roles::MANAGEMENT).
 * @param \App\Core\Auth\GlobalAuthorization $authorization Platform administrator.
 * @param \Nata\ORM\Entity $platformAdmin Who invites (recorded as the actor).
 * @return array{user: \Nata\ORM\Entity, existing: bool}
 * @throws \InvalidArgumentException Not a management role, or the email already has one (pt-PT).
 */
    public static function inviteAccount(Tenant $tenant, string $name, string $email, string $role, GlobalAuthorization $authorization, Entity $platformAdmin): array {
        return TenantContext::runAs($tenant, $authorization, 'Convite de uma conta de gestão da freguesia', function () use ($name, $email, $role, $platformAdmin): array {
            return StaffAccounts::create($name, $email, $role, [], Actor::platformAdmin($platformAdmin));
        });
    }

/**
 * Latest entries of the audit_log (global table), of a freguesia or of all,
 * without the entries that only record an access (ACCESS_ACTIONS).
 *
 * @param int|null $tenantId Freguesia (null: all, the platform's included).
 * @param int $limit Maximum.
 * @return array<int, \Nata\ORM\Entity>
 */
    public static function activity(?int $tenantId, int $limit = 10): array {
        $query = TableRegistry::get('Audit.AuditLog')->find()
            ->where(['AuditLog.action NOT IN' => self::ACCESS_ACTIONS])
            ->order(['AuditLog.id' => 'DESC'])
            ->limit($limit);
        if ($tenantId !== null) {
            $query->andWhere(['AuditLog.tenant_id' => $tenantId]);
        }

        return $query->toArray();
    }

/**
 * Site address of a freguesia.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @return string
 */
    public static function siteUrl(Tenant $tenant): string {
        return 'https://' . $tenant->domain;
    }

}
