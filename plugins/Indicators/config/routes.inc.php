<?php
/**
 * Indicators module: routes.
 *
 * Every route names the feature 'indicators': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/indicadores', ['plugin' => 'Indicators', 'controller' => 'indicators', 'feature' => 'indicators'], function () {
        Router::connect('/', ['action' => 'index']);
    });
