<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Site\SiteArea;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Core\Plugin;
use Nata\Filesystem\Folder;

/**
 * Copies the public files of the product site (CSS, captures, share image)
 * to public/plugin/site/, where the site's pages link them. Runs after
 * `composer install`/`update` (composer.json scripts) and by hand after
 * changing them in development (SITE_PLUGIN_PATH). Never on a request.
 */
class SiteAssets extends App {

/**
 * Description.
 *
 * @var string
 */
    protected $_description = 'Copia os ficheiros públicos do site do produto para public/plugin/site/ (sem site, não faz nada).';

/**
 * Runs the command.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Console.
 * @return int|null
 */
    protected function _run(Arguments $args, Io $io): ?int {
        if (!SiteArea::enabled()) {
            $io->out('Sem site do produto (SITE_HOST vazio ou o site não está instalado): nada a copiar.');

            return Command::CODE_SUCCESS;
        }
        $source = Plugin::path(SiteArea::PLUGIN) . 'public' . DS;
        $target = ROOT . 'public' . DS . 'plugin' . DS . 'site';
        if (!is_dir($source)) {
            $io->out('O site não tem ficheiros públicos.');

            return Command::CODE_SUCCESS;
        }
        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }
        if (!(new Folder($source))->copy(['to' => $target, 'scheme' => Folder::OVERWRITE])) {
            $io->err('Não foi possível copiar os ficheiros públicos do site para ' . $target . '.');

            return Command::CODE_ERROR;
        }
        $io->out('Ficheiros públicos do site copiados para public/plugin/site/.');

        return Command::CODE_SUCCESS;
    }

}
