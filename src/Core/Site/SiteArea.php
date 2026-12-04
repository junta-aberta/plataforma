<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Site;

use App\Core\Tenancy\Middleware\ResolveTenant;
use Nata\Core\ComposerPlugins;
use Nata\Core\Configure;
use Nata\Core\Plugin;
use Nata\Log\Log;
use Nata\Routing\Router;
use RuntimeException;
use Throwable;

/**
 * The product site (junta-aberta.pt): an area of its own host, without a
 * freguesia, whose code comes from another repository, a NataPHP plugin
 * mounted by the platform (an «external prefix», NataPHP 1.3).
 *
 * - Site.host: the host of the site (SITE_HOST). Empty: no site area.
 * - Site.pluginPath: development, the folder of the site's repository
 *   (SITE_PLUGIN_PATH, e.g. ../site), read in place: edits show at once, with
 *   no link and no copy.
 * - Otherwise the Composer package Site.package, installed only in the
 *   author's installation (composer.producao.json): the public composer.json
 *   never asks for it.
 *
 * The package registers no routes of its own: the platform mounts the paths of
 * its config/routes.inc.php on the site host (Router::scope(host, ['plugin' =>
 * 'Site'])). ResolveTenant gives the host the area 'site', and CheckArea keeps
 * the site routes on that host and every other route off it.
 */
final class SiteArea {

/**
 * Plugin name (namespace of the routes: ['plugin' => 'Site']).
 *
 * @var string
 */
    public const PLUGIN = 'Site';

/**
 * Composer package of the site, when Site.package is not set.
 *
 * @var string
 */
    public const PACKAGE = 'sergiodlopes/junta-aberta-site';

/**
 * Loads the site plugin (config/plugins.php), when a host is configured.
 *
 * Composer's discovery never loads the package on its own (it would run on
 * every host). A host without the plugin is logged and the area stays off: the
 * host answers 404 and the freguesias keep working.
 *
 * @return void
 */
    public static function load(): void {
        $package = self::package();
        $composer = (array)Configure::read('Plugins.composer');
        $composer['except'] = array_values(array_unique(array_merge((array)($composer['except'] ?? []), [$package])));
        Configure::write('Plugins.composer', $composer);

        if (self::host() === '' || Plugin::loaded(self::PLUGIN)) {
            return;
        }

        try {
            $path = (string)Configure::read('Site.pluginPath');
            if ($path !== '') {
                self::_loadFromPath($path);

                return;
            }
            if (ComposerPlugins::find($package) === null) {
                throw new RuntimeException(sprintf('o pacote %s não está instalado (composer.producao.json) e SITE_PLUGIN_PATH está vazio.', $package));
            }
            Plugin::load(self::PLUGIN, ['package' => $package, 'routes' => false]);
        } catch (Throwable $throwable) {
            Log::write('error', sprintf('Site %s sem o site: %s', self::host(), $throwable->getMessage()));
        }
    }

/**
 * Mounts the site's routes on its host (config/routes.inc.php).
 *
 * @return void
 */
    public static function routes(): void {
        if (!self::enabled()) {
            return;
        }
        $routesFile = Plugin::path(self::PLUGIN) . 'config' . DS . 'routes.inc.php';
        Router::scope(self::host(), ['plugin' => self::PLUGIN], function () use ($routesFile) {
            include $routesFile;
        });
    }

/**
 * Host of the site (lowercase, without port), or ''.
 *
 * @return string
 */
    public static function host(): string {
        return ResolveTenant::normalizeHost((string)Configure::read('Site.host'));
    }

/**
 * Whether the site area exists: a host and the plugin loaded.
 *
 * @return bool
 */
    public static function enabled(): bool {
        return self::host() !== '' && Plugin::loaded(self::PLUGIN);
    }

/**
 * Whether a request host is the site's.
 *
 * @param string $host Request host.
 * @return bool
 */
    public static function isHost(string $host): bool {
        return self::enabled() && ResolveTenant::normalizeHost($host) === self::host();
    }

/**
 * Composer package of the site.
 *
 * @return string
 */
    public static function package(): string {
        $package = (string)Configure::read('Site.package');

        return $package !== '' ? $package : self::PACKAGE;
    }

/**
 * Loads the plugin from a folder (development and tests): the PSR-4
 * namespaces of its composer.json are registered in Composer's loader.
 *
 * @param string $path Folder, absolute or relative to the platform's root.
 * @return void
 * @throws \RuntimeException When the folder has no composer.json.
 */
    private static function _loadFromPath(string $path): void {
        $isAbsolute = preg_match('#^([a-zA-Z]:)?[\\\\/]#', $path) === 1;
        $folder = realpath($isAbsolute ? $path : ROOT . $path);
        $manifest = $folder === false ? null : json_decode((string)@file_get_contents($folder . DS . 'composer.json'), true);
        if (!is_array($manifest)) {
            throw new RuntimeException(sprintf('SITE_PLUGIN_PATH (%s) não tem um composer.json.', $path));
        }

        $loader = require ROOT . 'vendor' . DS . 'autoload.php';
        foreach ((array)($manifest['autoload']['psr-4'] ?? []) as $namespace => $directories) {
            $paths = array_map(fn ($directory) => $folder . DS . trim((string)$directory, '/\\'), (array)$directories);
            $loader->addPsr4((string)$namespace, $paths, true);
        }
        Plugin::load(self::PLUGIN, ['path' => $folder, 'routes' => false]);
    }

}
