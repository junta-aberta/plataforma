<?php
/**
 * Gallery module (photo gallery): routes.
 *
 * Every route names the feature 'gallery': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/galeria', ['plugin' => 'Gallery', 'controller' => 'gallery', 'feature' => 'gallery'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:slug', ['action' => 'album'], ['pass' => ['slug'], 'slug' => '[a-z0-9-]+']);
    });

    Router::scope('/gestao/galeria', ['prefix' => 'admin', 'plugin' => 'Gallery', 'controller' => 'gallery', 'feature' => 'gallery'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
