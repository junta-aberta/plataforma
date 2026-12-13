<?php
/**
 * Indicators module: bootstrap.
 *
 * The entry in the public menu (only there, never on the home page:
 * config/surfaces.php). The figures come from the inbox (core) and
 * from the modules that register a table (App\Core\Indicators\PublicIndicators).
 *
 * @license EUPL-1.2
 */

use App\Core\Navigation\PublicMenu;

    PublicMenu::add('freguesia', 'indicators', 70, 'Indicadores', '/indicadores');
