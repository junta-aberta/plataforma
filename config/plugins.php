<?php
/**
 * Loading of the shared core and of the modules.
 *
 * - Core (src/Core/*): plugins with namespace App\Core\<Name>, only so that
 *   tables resolve through TableRegistry::get('<Name>.<Table>').
 * - Modules (plugins/*): each folder is a local plugin, namespace <Name> (the plugins/ folder and namespace of the NataPHP convention),
 *   with its own models, controllers, views, routes and migrations. Extracting
 *   a module into a package is moving the folder and changing the path.
 *
 * @license EUPL-1.2
 */

use App\Core\Site\SiteArea;
use Nata\Core\Plugin;

    foreach (['Tenancy', 'Features', 'Audit', 'Files', 'Auth', 'Streets', 'Inbox', 'Hours', 'Social', 'Campaigns', 'Portability', 'Shortcuts', 'Installation'] as $corePlugin) {
        Plugin::load($corePlugin, [
            'path' => APP . 'Core' . DS . $corePlugin . DS,
            'namespace' => 'App\\Core\\' . $corePlugin,
            'bootstrap' => false,
            'routes' => false,
        ]);
    }

    foreach (glob(ROOT . 'plugins' . DS . '*', GLOB_ONLYDIR) ?: [] as $moduleDir) {
        $module = basename($moduleDir);
        Plugin::load($module, [
            'path' => $moduleDir . DS,
            'namespace' => $module,
            'bootstrap' => is_file($moduleDir . DS . 'config' . DS . 'bootstrap.inc.php'),
            'routes' => is_file($moduleDir . DS . 'config' . DS . 'routes.inc.php'),
        ]);
    }
    unset($corePlugin, $moduleDir, $module);

/**
 * Product site (junta-aberta.pt), only when Site.host is set (App\Core\Site\SiteArea).
 */
    SiteArea::load();
