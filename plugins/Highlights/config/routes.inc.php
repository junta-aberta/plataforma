<?php
/**
 * Highlights module: routes (management only: the highlights are shown on the
 * home page, through the module's home section).
 *
 * Every route names the feature 'highlights': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/gestao/destaques', ['prefix' => 'admin', 'plugin' => 'Highlights', 'controller' => 'highlights', 'feature' => 'highlights'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/terminar', ['action' => 'end'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/manter', ['action' => 'keep'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/:direction', ['action' => 'move'], ['pass' => ['id', 'direction'], 'id' => '[0-9]+', 'direction' => 'subir|descer']);
    });
