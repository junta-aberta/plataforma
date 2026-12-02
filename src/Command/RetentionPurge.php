<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Retention\RetentionJobs;
use App\Core\Tenancy\TenantRunner;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;

/**
 * Applies the retention periods of the modules (RetentionJobs, registered in
 * each module's bootstrap) in every active tenant, e.g. the issues never
 * confirmed after 7 days. Run daily (cron).
 */
class RetentionPurge extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Aplica os prazos de conservação dos módulos em todas as freguesias (ex. ocorrências por confirmar há mais de 7 dias).';

/**
 * Runs the jobs in each tenant.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $exitCode = Command::CODE_SUCCESS;
        foreach (TenantRunner::forEachTenant(fn () => RetentionJobs::runForCurrentTenant()) as $result) {
            if ($result['error'] !== null) {
                $io->err(sprintf('%s: falhou (%s)', $result['tenant']->slug, $result['error']->getMessage()));
                $exitCode = Command::CODE_ERROR;
                continue;
            }
            foreach ((array)$result['result'] as $name => $count) {
                if ($count > 0) {
                    $io->out(sprintf('%s: %s, %d apagados', $result['tenant']->slug, $name, $count));
                }
            }
        }

        return $exitCode;
    }

}
