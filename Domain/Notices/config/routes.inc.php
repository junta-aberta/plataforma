<?php
/**
 * Notices module: routes.
 *
 * Every route names the feature 'notices': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/avisos', [
        'plugin' => 'Notices',
        'controller' => 'notices',
        'action' => 'index',
        'feature' => 'notices',
    ]);

    Router::connect('/avisos/:id', [
        'plugin' => 'Notices',
        'controller' => 'notices',
        'action' => 'view',
        'feature' => 'notices',
    ], [
        'pass' => ['id'],
        'id' => '[0-9]+',
    ]);

    Router::scope('/gestao/avisos', ['prefix' => 'admin', 'plugin' => 'Notices', 'controller' => 'notices', 'feature' => 'notices'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
