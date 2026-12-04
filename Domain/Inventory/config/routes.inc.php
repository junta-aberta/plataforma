<?php
/**
 * Inventory module (inventory and registry of the assets): routes. Only the
 * management area.
 *
 * Every route names the feature 'inventory': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/gestao/inventario', ['prefix' => 'admin', 'plugin' => 'Inventory', 'controller' => 'inventory', 'feature' => 'inventory'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/exportar', ['action' => 'export']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/etiqueta', ['action' => 'label'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/registos/novo', ['action' => 'addEvent'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/registos/:id/editar', ['action' => 'editEvent'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/registos/:id/apagar', ['action' => 'deleteEvent'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
