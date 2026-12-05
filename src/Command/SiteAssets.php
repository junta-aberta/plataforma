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
use Nata\Core\Configure;
use Nata\Core\Plugin;
use Nata\Filesystem\Folder;

/**
 * Development only: copies the public files of the product site read from
 * SITE_PLUGIN_PATH (CSS, captures, share image) to public/plugin/site/, where
 * the site's pages link them. Runs after `composer install`/`update`
 * (composer.json scripts) and by hand after changing them. Never on a request.
 *
 * In production the site is a Composer package ("public": true) and the
 * NataPHP script sync-plugin-assets.php copies its files at install time,
 * without the app's configuration.
 */
class SiteAssets extends App {

/**
 * Description.
 *
 * @var string
 */
    protected $_description = 'Desenvolvimento: copia os ficheiros públicos do site lido de SITE_PLUGIN_PATH para public/plugin/site/ (o pacote do Composer é copiado pelo sync-plugin-assets do NataPHP).';

/**
 * Runs the command.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Console.
 * @return int|null
 */
    protected function _run(Arguments $args, Io $io): ?int {
        if ((string)Configure::read('Site.pluginPath') === '') {
            $io->out('Sem SITE_PLUGIN_PATH: o site instalado pelo Composer é copiado pelo sync-plugin-assets do NataPHP.');

            return Command::CODE_SUCCESS;
        }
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
