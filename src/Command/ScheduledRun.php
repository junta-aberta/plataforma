<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Scheduler\ScheduledJobs;
use App\Core\Tenancy\TenantRunner;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;

/**
 * Runs the frequent jobs of the modules (ScheduledJobs, registered in each
 * module's bootstrap) in every active tenant, e.g. posting on Facebook the
 * news items scheduled for now. Run every 5 minutes (cron); says nothing when
 * there was nothing to do.
 */
class ScheduledRun extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Corre as tarefas frequentes dos módulos em todas as freguesias (ex.: publicar no Facebook as notícias agendadas). Para o cron, a cada 5 minutos.';

/**
 * Runs every job in every tenant.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Io.
 * @return int|null
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $exitCode = Command::CODE_SUCCESS;
        foreach (TenantRunner::forEachTenant(fn () => ScheduledJobs::runForCurrentTenant()) as $result) {
            $slug = $result['tenant']->slug;
            if ($result['error'] !== null) {
                $io->err(sprintf('%s %s: falhou (%s)', gmdate('Y-m-d H:i'), $slug, $result['error']->getMessage()));
                $exitCode = Command::CODE_ERROR;
                continue;
            }
            foreach ((array)$result['result'] as $name => $jobResult) {
                if ($jobResult['error'] !== null) {
                    $io->err(sprintf('%s %s: %s falhou (%s)', gmdate('Y-m-d H:i'), $slug, $name, $jobResult['error']->getMessage()));
                    $exitCode = Command::CODE_ERROR;
                } elseif ($jobResult['summary'] !== null) {
                    $io->out(sprintf('%s %s: %s, %s', gmdate('Y-m-d H:i'), $slug, $name, $jobResult['summary']));
                }
            }
        }

        return $exitCode;
    }

}
