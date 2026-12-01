<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit;

use App\Core\Auth\Actor;
use App\Core\Auth\GlobalAuthorization;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use RuntimeException;
use Throwable;

/**
 * Writes to the audit_log.
 */
class AuditLogger {

/**
 * Records the start of a global administration action and returns the entry id.
 *
 * @param string $action Action (e.g. tenancy.without_scoping).
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who asks, and from where.
 * @param string $reason Reason given.
 * @param int|null $tenantId Freguesia being acted on, if any.
 * @return int Entry id.
 * @throws \RuntimeException If the entry is not saved (the action must not run).
 */
    public static function record(string $action, GlobalAuthorization $authorization, string $reason, ?int $tenantId = null): int {
        $entry = TableRegistry::get('Audit.AuditLog')->save([
            'tenant_id' => $tenantId,
            'action' => $action,
            'actor_type' => $authorization->type,
            'actor_id' => $authorization->identifier,
            'reason' => $reason,
        ]);
        if (!$entry || empty($entry->id)) {
            throw new RuntimeException('Could not save the audit entry.');
        }

        return (int)$entry->id;
    }

/**
 * Records an event (login, logout, failed login, role change…).
 *
 * @param string $action Action (e.g. auth.login).
 * @param \App\Core\Auth\Actor $actor Who performed the action.
 * @param int|null $tenantId Freguesia, if any.
 * @param string $description Short description (reason column).
 * @param array $details Details (JSON). Never personal data in clear: use an HMAC.
 * @param string|null $ip Request IP.
 * @param bool $success Whether the action succeeded.
 * @return int Entry id.
 * @throws \RuntimeException If the entry is not saved.
 */
    public static function event(string $action, Actor $actor, ?int $tenantId, string $description, array $details = [], ?string $ip = null, bool $success = true): int {
        $entry = TableRegistry::get('Audit.AuditLog')->save([
            'tenant_id' => $tenantId,
            'action' => $action,
            'actor_type' => $actor->type,
            'actor_id' => $actor->identifier,
            'reason' => mb_substr($description, 0, 500),
            'ip' => $ip === null ? null : mb_substr($ip, 0, 45),
            'details' => $details === [] ? null : $details,
            'success' => $success ? 1 : 0,
        ]);
        if (!$entry || empty($entry->id)) {
            throw new RuntimeException('Could not save the audit entry.');
        }

        return (int)$entry->id;
    }

/**
 * Deletes the entries older than the retention period of each action
 * (Audit.retentionDays).
 *
 * @param int|null $now Reference instant (timestamp; defaults to now).
 * @return array<string, int> Deleted entries per action.
 */
    public static function applyRetention(?int $now = null): array {
        $now ??= time();
        $deletedPerAction = [];
        foreach ((array)Configure::read('Audit.retentionDays') as $action => $days) {
            $cutoff = gmdate('Y-m-d H:i:s', $now - (int)$days * 86400);
            $deletedPerAction[$action] = (int)TableRegistry::get('Audit.AuditLog')->deleteAll([
                'action' => $action,
                'created <' => $cutoff,
            ]);
        }

        return $deletedPerAction;
    }

/**
 * Closes an entry with the operations executed and the outcome.
 *
 * @param int $id Entry id.
 * @param array<int, string> $operations Operations (type and table) executed.
 * @param \Throwable|null $error Exception that interrupted the action, if any.
 * @return void
 */
    public static function finish(int $id, array $operations, ?Throwable $error = null): void {
        TableRegistry::get('Audit.AuditLog')->updateAll([
            'operations' => json_encode(array_values($operations), JSON_UNESCAPED_UNICODE),
            'success' => $error === null ? 1 : 0,
            'error' => $error === null ? null : mb_substr(get_class($error) . ': ' . $error->getMessage(), 0, 1000),
        ], ['id' => $id]);
    }

}
