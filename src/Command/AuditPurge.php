<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\AuditLogger;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;

/**
 * Applies the retention periods of the audit_log (Audit.retentionDays), e.g.
 * login failures: 90 days. Run daily (cron).
 */
class AuditPurge extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Apaga do audit_log as entradas com o prazo de conservação ultrapassado (ex. falhas de login: 90 dias).';

/**
 * Applies the retention periods.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        foreach (AuditLogger::applyRetention() as $action => $deletedCount) {
            $io->out(sprintf('%s: %d apagadas', $action, $deletedCount));
        }

        return Command::CODE_SUCCESS;
    }

}
