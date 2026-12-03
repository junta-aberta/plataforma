<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit;

use App\Core\Auth\GlobalAuthorization;
use Nata\ORM\TableRegistry;

/**
 * Entries of the audit_log as the platform administration shows them: when,
 * which freguesia, what (AuditActions), who and the result. The names come
 * from the global tables (freguesias, platform administrators); an account of
 * a freguesia is shown by its number, because reading its name would be one
 * more global access.
 */
final class AuditEntries {

/**
 * Rows for the views.
 *
 * @param array<int, \Nata\ORM\Entity> $entries Entries of Audit.AuditLog.
 * @return array<int, array{id: int, created: mixed, tenant_id: int|null, tenant: string, action: string, label: string, actor: string, reason: string, success: bool|null, error: string, described: bool}>
 */
    public static function present(array $entries): array {
        if ($entries === []) {
            return [];
        }
        $tenantNames = [];
        foreach (TableRegistry::get('Tenancy.Tenants')->find()->select(['Tenants.id', 'Tenants.name'])->hydrate(false)->toArray() as $row) {
            $tenantNames[(int)$row['id']] = (string)$row['name'];
        }
        $adminNames = [];
        foreach (TableRegistry::get('Auth.PlatformAdmins')->find()->select(['PlatformAdmins.id', 'PlatformAdmins.name'])->hydrate(false)->toArray() as $row) {
            $adminNames[(int)$row['id']] = (string)$row['name'];
        }

        $rows = [];
        foreach ($entries as $entry) {
            $tenantId = $entry->tenant_id === null ? null : (int)$entry->tenant_id;
            $rows[] = [
                'id' => (int)$entry->id,
                'created' => $entry->created,
                'tenant_id' => $tenantId,
                'tenant' => $tenantId === null ? 'Plataforma' : ($tenantNames[$tenantId] ?? sprintf('Freguesia n.º %d', $tenantId)),
                'action' => (string)$entry->action,
                'label' => AuditActions::label((string)$entry->action),
                'actor' => self::actor((string)$entry->actor_type, (string)$entry->actor_id, $adminNames),
                'reason' => (string)$entry->reason,
                'success' => $entry->success === null ? null : (bool)$entry->success,
                'error' => (string)$entry->error,
                'described' => in_array((string)$entry->action, AuditActions::DESCRIBED, true),
            ];
        }

        return $rows;
    }

/**
 * Who did it, in words.
 *
 * @param string $type Actor type (Actor, GlobalAuthorization).
 * @param string $identifier Actor id.
 * @param array<int, string> $adminNames Platform administrator id => name.
 * @return string
 */
    public static function actor(string $type, string $identifier, array $adminNames = []): string {
        switch ($type) {
            case GlobalAuthorization::PLATFORM_ADMIN:
                return $adminNames[(int)$identifier] ?? sprintf('Administrador da plataforma n.º %s', $identifier);
            case 'user':
                return sprintf('Conta n.º %s da freguesia', $identifier);
            case GlobalAuthorization::CONSOLE:
                return 'Consola';
            default:
                return 'Sem sessão';
        }
    }

}
