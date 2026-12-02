<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Retention;

use Closure;

/**
 * Retention periods of the modules: each module registers in its bootstrap
 * what it deletes after a while (e.g. the issues never confirmed), and the
 * retention_purge command (daily cron) runs every job in every active tenant.
 *
 * The core never knows the modules, and a module never sets the tenant: the
 * command does it (TenantRunner), the job only works in the current tenant.
 */
class RetentionJobs {

/**
 * Registered jobs: name => job.
 *
 * @var array<string, \Closure>
 */
    private static array $_jobs = [];

/**
 * Registers a job.
 *
 * @param string $name Name shown by the command (e.g. 'issues.unconfirmed').
 * @param \Closure $job fn(): int, deletes in the current tenant and returns how many records it deleted.
 * @return void
 */
    public static function register(string $name, Closure $job): void {
        self::$_jobs[$name] = $job;
    }

/**
 * Registered jobs.
 *
 * @return array<string, \Closure>
 */
    public static function all(): array {
        return self::$_jobs;
    }

/**
 * Runs every job in the current tenant.
 *
 * @return array<string, int> Name => records deleted.
 */
    public static function runForCurrentTenant(): array {
        $counts = [];
        foreach (self::$_jobs as $name => $job) {
            $counts[$name] = (int)$job();
        }

        return $counts;
    }

}
