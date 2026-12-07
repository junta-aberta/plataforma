<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Imports\ImportJobs;
use App\Core\Tenancy\TenantRunner;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;

/**
 * Runs the imports of the modules from outside sources (ImportJobs,
 * registered in each module's bootstrap) in every active tenant, e.g. the
 * planned interruptions of E-REDES. Run daily (cron).
 */
class ImportsRun extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Corre as importações dos módulos em todas as freguesias (ex.: cortes programados da E-REDES, para aprovação da junta).';

/**
 * Runs every import in every tenant.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Io.
 * @return int|null
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $exitCode = Command::CODE_SUCCESS;
        foreach (TenantRunner::forEachTenant(fn () => ImportJobs::runForCurrentTenant()) as $result) {
            $slug = $result['tenant']->slug;
            if ($result['error'] !== null) {
                $io->err(sprintf('%s: falhou (%s)', $slug, $result['error']->getMessage()));
                $exitCode = Command::CODE_ERROR;
                continue;
            }
            foreach ((array)$result['result'] as $name => $jobResult) {
                if ($jobResult['error'] !== null) {
                    $io->err(sprintf('%s: %s falhou (%s)', $slug, $name, $jobResult['error']->getMessage()));
                    $exitCode = Command::CODE_ERROR;
                } elseif ($jobResult['summary'] !== null) {
                    $io->out(sprintf('%s: %s, %s', $slug, $name, $jobResult['summary']));
                }
            }
        }

        return $exitCode;
    }

}
