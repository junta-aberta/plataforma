<?php
/**
 * Requests module: routes.
 *
 * Every route names the feature 'requests': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/pedidos', [
        'plugin' => 'Requests',
        'controller' => 'requests',
        'action' => 'index',
        'feature' => 'requests',
    ]);
