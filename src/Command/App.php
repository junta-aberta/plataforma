<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Tenancy\ExecutorTenant;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Base dos comandos de consola.
 *
 * Fora do pedido HTTP não há tenant: um comando que use tabelas de domínio tem de
 * o definir explicitamente com _paraTenant() (ou ExecutorTenant), que limpa o
 * contexto no fim.
 */
class App extends Command {

/**
 * Opções do comando.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        return $optionParser;
    }

/**
 * Executa o comando.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    public function execute(Arguments $args, Io $io): ?int {
        return $this->_run($args, $io);
    }

/**
 * Trabalho do comando (subclasses).
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        return Command::CODE_SUCCESS;
    }

/**
 * Executa $trabalho no contexto da freguesia com o slug indicado.
 *
 * @param string $slug Slug da freguesia.
 * @param callable $trabalho Recebe o tenant.
 * @return mixed O que $trabalho devolver.
 * @throws \RuntimeException Freguesia inexistente ou inativa.
 */
    protected function _paraTenant(string $slug, callable $trabalho): mixed {
        $tenant = TableRegistry::get('Tenancy.Tenants')->ativoPorSlug($slug);
        if ($tenant === null) {
            throw new RuntimeException(sprintf('Freguesia inexistente ou inativa: %s', $slug));
        }

        return ExecutorTenant::executar($tenant, $trabalho);
    }

}
