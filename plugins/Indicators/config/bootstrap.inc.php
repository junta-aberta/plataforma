<?php
/**
 * Indicators module: bootstrap.
 *
 * The entry in the public menu. The figures come from the inbox (core) and
 * from the modules that register a table (App\Core\Indicators\PublicIndicators).
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;

    PublicMenu::add('freguesia', 'indicators', 70, 'Indicadores', '/indicadores');

    // «Encontre também» on the home page.
    HomeLinks::register('indicators', 'indicators', 90, HomeLinks::page('Indicadores', 'Quantos pedidos chegam à junta e quanto tempo demoram a ser tratados.', '/indicadores'));
