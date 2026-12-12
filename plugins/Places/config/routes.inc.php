<?php
/**
 * Places module: routes.
 *
 * Every route names the feature 'places': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/locais', ['plugin' => 'Places', 'controller' => 'places', 'feature' => 'places'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:slug', ['action' => 'view'], ['pass' => ['slug'], 'slug' => '[a-z0-9-]+']);
    });

    Router::scope('/gestao/locais', ['prefix' => 'admin', 'plugin' => 'Places', 'controller' => 'places', 'feature' => 'places'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
