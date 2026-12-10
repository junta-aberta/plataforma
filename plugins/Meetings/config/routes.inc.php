<?php
/**
 * Meetings module: routes.
 *
 * Every route names the feature 'meetings': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/reunioes', ['plugin' => 'Meetings', 'controller' => 'meetings', 'feature' => 'meetings'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/avisos/:token', ['action' => 'subscription'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
    });

    Router::scope('/gestao/reunioes', ['prefix' => 'admin', 'plugin' => 'Meetings', 'controller' => 'meetings', 'feature' => 'meetings'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/documentos/:id/apagar', ['action' => 'deleteFile'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
