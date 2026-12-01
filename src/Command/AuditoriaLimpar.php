<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\RegistoAuditoria;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;

/**
 * Aplica os prazos de conservação do audit_log (Auditoria.conservacaoDias), ex.
 * falhas de login: 90 dias. Correr diariamente (cron).
 */
class AuditoriaLimpar extends App {

/**
 * Descrição na ajuda.
 *
 * @var string
 */
    protected $_description = 'Apaga do audit_log as entradas com o prazo de conservação ultrapassado (ex. falhas de login: 90 dias).';

/**
 * Aplica os prazos.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        foreach (RegistoAuditoria::aplicarConservacao() as $acao => $apagadas) {
            $io->out(sprintf('%s: %d apagadas', $acao, $apagadas));
        }

        return Command::CODE_SUCCESS;
    }

}
