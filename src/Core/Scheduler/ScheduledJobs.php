<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Scheduler;

use App\Core\Features\Features;
use Closure;
use Throwable;

/**
 * Frequent jobs of the modules, for what has to happen at a given time and not
 * only when someone opens a page (e.g. posting on Facebook a news item
 * scheduled for 9:00): each module registers its job in its bootstrap, and the
 * scheduled_run command (cron, every 5 minutes) runs every job of an enabled
 * feature in every active tenant.
 *
 * The core never knows the modules, and a module never sets the tenant: the
 * command does it (TenantRunner), the job only works in the current tenant. A
 * job is quick and does nothing most of the times; one that fails does not
 * stop the others.
 */
class ScheduledJobs {

/**
 * Registered jobs: name => feature and job.
 *
 * @var array<string, array{feature: ?string, job: \Closure}>
 */
    private static array $_jobs = [];

/**
 * Registers a job.
 *
 * @param string $name Name shown by the command (e.g. 'news.facebook').
 * @param string|null $feature Feature that enables it (null: a job of the core, always on).
 * @param \Closure $job fn(): ?string, works in the current tenant and returns a summary for the log (null: nothing done).
 * @return void
 */
    public static function register(string $name, ?string $feature, Closure $job): void {
        self::$_jobs[$name] = ['feature' => $feature, 'job' => $job];
    }

/**
 * Removes a job (the tests).
 *
 * @param string $name Name.
 * @return void
 */
    public static function unregister(string $name): void {
        unset(self::$_jobs[$name]);
    }

/**
 * Registered jobs.
 *
 * @return array<string, array{feature: string, job: \Closure}>
 */
    public static function all(): array {
        return self::$_jobs;
    }

/**
 * Runs every job of an enabled feature in the current tenant.
 *
 * @return array<string, array{summary: string|null, error: \Throwable|null}> Name => result.
 */
    public static function runForCurrentTenant(): array {
        $results = [];
        foreach (self::$_jobs as $name => $definition) {
            if ($definition['feature'] !== null && !Features::enabled($definition['feature'])) {
                continue;
            }
            try {
                $summary = ($definition['job'])();
                $results[$name] = ['summary' => $summary === null ? null : (string)$summary, 'error' => null];
            } catch (Throwable $throwable) {
                $results[$name] = ['summary' => null, 'error' => $throwable];
            }
        }

        return $results;
    }

}
