<?php
/**
 * Whistleblowing module: routes.
 *
 * Every route names the feature 'whistleblowing': with the feature disabled
 * for the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/denuncias', ['plugin' => 'Whistleblowing', 'controller' => 'whistleblowing', 'feature' => 'whistleblowing'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/enviada', ['action' => 'sent']);
        Router::connect('/acompanhar', ['action' => 'follow']);
    });

    Router::scope('/gestao/denuncias', ['prefix' => 'admin', 'plugin' => 'Whistleblowing', 'controller' => 'whistleblowing', 'feature' => 'whistleblowing'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/configuracao', ['action' => 'settings']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
