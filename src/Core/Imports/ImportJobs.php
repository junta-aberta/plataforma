<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Imports;

use App\Core\Features\Features;
use Closure;
use Throwable;

/**
 * Imports of the modules from outside sources (e.g. the planned
 * interruptions of E-REDES): each module registers in its bootstrap what it
 * imports, and the imports_run command (daily cron) runs every job of an
 * enabled feature in every active tenant.
 *
 * The core never knows the modules, and a module never sets the tenant: the
 * command does it (TenantRunner), the job only works in the current tenant.
 * A job that fails does not stop the others. A job that a freshly seeded
 * tenant needs at once (the demonstration is reset every night) says so
 * ($afterSeed): the seed command runs it after the commit.
 */
class ImportJobs {

/**
 * Registered jobs: name => feature and job.
 *
 * @var array<string, array{feature: string, job: \Closure, afterSeed: bool}>
 */
    private static array $_jobs = [];

/**
 * Registers a job.
 *
 * @param string $name Name shown by the command (e.g. 'outages.eredes').
 * @param string $feature Feature that enables it.
 * @param \Closure $job fn(): ?string, imports in the current tenant and returns a summary for the log (null: nothing to say, e.g. not configured).
 * @param bool $afterSeed Whether the seed command runs it too (a job that never changes the seeded content).
 * @return void
 */
    public static function register(string $name, string $feature, Closure $job, bool $afterSeed = false): void {
        self::$_jobs[$name] = ['feature' => $feature, 'job' => $job, 'afterSeed' => $afterSeed];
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
 * @return array<string, array{feature: string, job: \Closure, afterSeed: bool}>
 */
    public static function all(): array {
        return self::$_jobs;
    }

/**
 * Runs every job of an enabled feature in the current tenant (or only the
 * ones the seed runs).
 *
 * @param bool $afterSeedOnly Only the jobs registered with $afterSeed.
 * @return array<string, array{summary: string|null, error: \Throwable|null}> Name => result.
 */
    public static function runForCurrentTenant(bool $afterSeedOnly = false): array {
        $results = [];
        foreach (self::$_jobs as $name => $definition) {
            if (!Features::enabled($definition['feature']) || ($afterSeedOnly && !$definition['afterSeed'])) {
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
