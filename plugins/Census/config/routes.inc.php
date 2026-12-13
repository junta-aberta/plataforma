<?php
/**
 * Census module: routes.
 *
 * Every route names the feature 'census': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/censos', ['plugin' => 'Census', 'controller' => 'census', 'feature' => 'census'], function () {
        Router::connect('/', ['action' => 'index']);
    });

    Router::scope('/gestao/censos', ['prefix' => 'admin', 'plugin' => 'Census', 'controller' => 'census', 'feature' => 'census'], function () {
        Router::connect('/', ['action' => 'index']);
    });
