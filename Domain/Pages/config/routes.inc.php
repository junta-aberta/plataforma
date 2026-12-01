<?php
/**
 * Pages module: routes.
 *
 * Every route names the feature 'pages': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/paginas', [
        'plugin' => 'Pages',
        'controller' => 'pages',
        'action' => 'index',
        'feature' => 'pages',
    ]);
