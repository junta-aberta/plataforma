<?php
/**
 * Atestados module: routes.
 *
 * Every route names the feature 'atestados': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/atestados', [
        'plugin' => 'Atestados',
        'controller' => 'atestados',
        'action' => 'index',
        'feature' => 'atestados',
    ]);
