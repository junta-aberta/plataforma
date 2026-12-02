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

    Router::scope('/atestados', ['plugin' => 'Atestados', 'controller' => 'atestados', 'feature' => 'atestados'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/pedir', ['action' => 'request']);
        Router::connect('/verificar', ['action' => 'verify']);
        Router::connect('/verificar/:code', ['action' => 'verify'], ['pass' => ['code'], 'code' => '[A-Za-z0-9-]{12,14}']);
    });

    Router::scope('/gestao/atestados', ['prefix' => 'admin', 'plugin' => 'Atestados', 'controller' => 'atestados', 'feature' => 'atestados'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/configuracao', ['action' => 'settings']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/emitir', ['action' => 'issue'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/recusar', ['action' => 'reject'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
