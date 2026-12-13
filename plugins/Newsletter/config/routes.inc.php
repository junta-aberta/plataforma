<?php
/**
 * Newsletter module: routes.
 *
 * Every route names the feature 'newsletter': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/subscrever', ['plugin' => 'Newsletter', 'controller' => 'newsletter', 'feature' => 'newsletter'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:token', ['action' => 'subscriber'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]+']);
    });

    Router::scope('/gestao/newsletter', ['prefix' => 'admin', 'plugin' => 'Newsletter', 'controller' => 'newsletter', 'feature' => 'newsletter'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/teste', ['action' => 'test'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/enviar', ['action' => 'send'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
