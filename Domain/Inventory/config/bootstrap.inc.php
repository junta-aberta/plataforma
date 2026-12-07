<?php
/**
 * Inventory module (inventory and registry of the assets): bootstrap.
 *
 * The path of the management area and how far ahead the management area
 * shows the maintenance and inspections due. Nothing public.
 *
 * @license EUPL-1.2
 */

use Nata\Core\Configure;

    Configure::write('Features.adminUrls.inventory', '/gestao/inventario');
    Configure::write('Features.adminGroups.inventory', 'services');

    Configure::write('Inventory', [
        // Days ahead the list shows the maintenance and inspections due (and
        // the overdue ones).
        'dueNoticeDays' => 30,
    ]);
