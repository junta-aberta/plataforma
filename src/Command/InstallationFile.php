<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Installation\InstallationFiles;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;

/**
 * Sets, removes or lists the files common to every freguesia of the
 * installation (App\Core\Installation\InstallationFiles), such as the logo of
 * the Espaço Cidadão network. Without options, lists the registered ones.
 *
 * Examples:
 *   bin/nata installation_file
 *   bin/nata installation_file --key=citizen_space.logo --file=/caminho/logotipo.png
 *   bin/nata installation_file --key=citizen_space.logo --remove
 */
class InstallationFile extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Define, retira ou lista os ficheiros comuns a todas as freguesias da instalação (como o logótipo do Espaço Cidadão).';

/**
 * Runs the command.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $key = trim((string)$args->getOption('key'));
        if ($key === '') {
            return $this->_list($io);
        }
        if (!InstallationFiles::isRegistered($key)) {
            $io->err(sprintf('Não há nenhum ficheiro «%s». Sem opções, o comando lista os que existem.', $key));

            return Command::CODE_ERROR;
        }

        if ($args->getOption('remove')) {
            if (!InstallationFiles::remove($key)) {
                $io->out('Não estava definido.');

                return Command::CODE_SUCCESS;
            }
            AuditLogger::event('installation.file_removed', Actor::console($this), null, 'Installation file removed', ['key' => $key]);
            $io->out('Retirado. As páginas deixam de o mostrar.');

            return Command::CODE_SUCCESS;
        }

        $sourcePath = trim((string)$args->getOption('file'));
        if ($sourcePath === '') {
            $io->err('Indique --file=<imagem> ou --remove.');

            return Command::CODE_ERROR;
        }
        try {
            $file = InstallationFiles::set($key, $sourcePath);
        } catch (InvalidArgumentException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }
        AuditLogger::event('installation.file_set', Actor::console($this), null, 'Installation file set', [
            'key' => $key,
            'path' => (string)$file->path,
        ]);
        $io->out(sprintf('Definido: %s (%d × %d px). Aparece logo em todas as freguesias.', InstallationFiles::registered()[$key]['label'], (int)$file->width, (int)$file->height));

        return Command::CODE_SUCCESS;
    }

/**
 * Lists the registered files and whether each one is set.
 *
 * @param \Nata\Console\Io $io Input and output.
 * @return int
 */
    private function _list(Io $io): int {
        $registered = InstallationFiles::registered();
        if ($registered === []) {
            $io->out('Nenhum módulo pede ficheiros da instalação.');

            return Command::CODE_SUCCESS;
        }
        foreach ($registered as $key => $entry) {
            $file = InstallationFiles::get($key);
            $io->out(sprintf('%s: %s', $key, $entry['label']));
            $io->out('  ' . $entry['description']);
            $io->out('  ' . ($file === null ? 'Por definir.' : sprintf('Definido: %s (%d × %d px).', InstallationFiles::url($key), (int)$file->width, (int)$file->height)));
        }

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
            'key' => ['help' => 'Chave do ficheiro (sem opções, o comando lista-as).'],
            'file' => ['help' => 'Imagem PNG, JPEG ou WebP, até 2 MB.'],
            'remove' => ['help' => 'Retira o ficheiro.', 'boolean' => true],
        ]);

        return $optionParser;
    }

}
