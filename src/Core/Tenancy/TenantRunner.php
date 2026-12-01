<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Runner for jobs outside the HTTP request (commands, cron, queues).
 *
 * Sets the tenant explicitly for each job and clears the TenantContext at the
 * end (finally), so that a long-running process never inherits the tenant of the
 * previous job. Code outside HTTP must never use domain tables without going
 * through here.
 */
class TenantRunner {

/**
 * Runs $job in the context of $tenant.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia of the job.
 * @param callable $job Receives the tenant.
 * @return mixed Whatever $job returns.
 */
    public static function run(Tenant $tenant, callable $job): mixed {
        return TenantContext::run($tenant, fn () => $job($tenant));
    }

/**
 * Runs $job in each active freguesia, one at a time.
 *
 * A failure in one freguesia does not stop the following ones: it goes into the
 * result.
 *
 * @param callable $job Receives the tenant.
 * @return array<int, array{tenant: \App\Core\Tenancy\Model\Entity\Tenant, result: mixed, error: ?\Throwable}>
 */
    public static function forEachTenant(callable $job): array {
        $results = [];
        foreach (TableRegistry::get('Tenancy.Tenants')->allActive() as $tenant) {
            $result = null;
            $error = null;
            try {
                $result = self::run($tenant, $job);
            } catch (Throwable $throwable) {
                $error = $throwable;
            }
            $results[] = ['tenant' => $tenant, 'result' => $result, 'error' => $error];
        }

        return $results;
    }

}
