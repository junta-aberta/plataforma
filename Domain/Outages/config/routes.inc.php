<?php
/**
 * Outages module (planned cuts of electricity, water and others): routes.
 *
 * Every route names the feature 'outages': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/cortes', ['plugin' => 'Outages', 'controller' => 'outages', 'feature' => 'outages'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/inscricao/:token', ['action' => 'subscription'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
    });

    Router::scope('/gestao/cortes', ['prefix' => 'admin', 'plugin' => 'Outages', 'controller' => 'outages', 'feature' => 'outages'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/aprovar', ['action' => 'approve'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/recusar', ['action' => 'dismiss'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/e-redes', ['action' => 'eredes']);
    });
