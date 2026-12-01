<?php
/**
 * Events module: routes.
 *
 * Every route names the feature 'events': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/agenda', [
        'plugin' => 'Events',
        'controller' => 'events',
        'action' => 'index',
        'feature' => 'events',
    ]);

    Router::connect('/agenda/:id', [
        'plugin' => 'Events',
        'controller' => 'events',
        'action' => 'view',
        'feature' => 'events',
    ], [
        'pass' => ['id'],
        'id' => '[0-9]+',
    ]);

    Router::scope('/gestao/agenda', ['prefix' => 'admin', 'plugin' => 'Events', 'controller' => 'events', 'feature' => 'events'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
