<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Auth\GlobalAuthorization;
use App\Core\Portability\TenantImport as Importer;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;

/**
 * Puts the export of a freguesia (the ZIP of «Exportar dados») in this
 * installation, which must be of the same version and not have it yet.
 *
 * Example:
 *   bin/nata tenant_import --file=junta-aberta-vale-exemplo-20261211.zip --domain=junta.exemplo.pt
 */
class TenantImport extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Importa a exportação de uma freguesia (o ZIP de «Exportar dados») para esta instalação, que tem de ter a mesma versão.';

/**
 * Imports.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $file = (string)$args->getOption('file');
        if ($file === '') {
            $io->err('Indique o ficheiro: --file=<exportação>.zip');

            return Command::CODE_ERROR;
        }
        $domain = $args->getOption('domain');
        set_time_limit(0);
        try {
            $result = Importer::import($file, $domain === null || $domain === '' ? null : (string)$domain, GlobalAuthorization::forConsole($this));
        } catch (InvalidArgumentException $exception) {
            $io->err('Não importado: ' . $exception->getMessage());

            return Command::CODE_ERROR;
        }
        $io->out(sprintf('Importada: %s (%s), id %d: %d registos e %d ficheiros.', $result['slug'], $result['domain'], $result['tenant_id'], $result['rows'], $result['files']));
        $io->out('As contas não têm palavra-passe: cada pessoa define uma nova em «Criar conta ou recuperar o acesso», ou envie-lhe um link com user_password_link. A página do Facebook liga-se de novo na gestão.');

        return Command::CODE_SUCCESS;
    }

/**
 * Command options.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addOptions([
            'file' => ['help' => 'O ficheiro ZIP da exportação.'],
            'domain' => ['help' => 'Outro domínio para a freguesia (por omissão, o da exportação).'],
        ]);

        return $optionParser;
    }

}
