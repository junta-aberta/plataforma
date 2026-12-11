<?php
/**
 * Highlights module: routes: the page with every highlight on the site
 * (/destaques; the home page shows the first) and the management.
 *
 * Every route names the feature 'highlights': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/destaques', ['plugin' => 'Highlights', 'controller' => 'highlights', 'feature' => 'highlights'], function () {
        Router::connect('/', ['action' => 'index']);
    });

    Router::scope('/gestao/destaques', ['prefix' => 'admin', 'plugin' => 'Highlights', 'controller' => 'highlights', 'feature' => 'highlights'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/terminar', ['action' => 'end'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/manter', ['action' => 'keep'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/:direction', ['action' => 'move'], ['pass' => ['id', 'direction'], 'id' => '[0-9]+', 'direction' => 'subir|descer']);
    });
