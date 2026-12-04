<?php
/**
 * Pharmacies module (pharmacies on duty): routes.
 *
 * Every route names the feature 'pharmacies': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/farmacias', ['plugin' => 'Pharmacies', 'controller' => 'pharmacies', 'feature' => 'pharmacies'], function () {
        Router::connect('/', ['action' => 'index']);
    });

    Router::scope('/gestao/farmacias', ['prefix' => 'admin', 'plugin' => 'Pharmacies', 'controller' => 'pharmacies', 'feature' => 'pharmacies'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/turnos/novo', ['action' => 'addShift']);
        Router::connect('/turnos/:id/editar', ['action' => 'editShift'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/turnos/:id/apagar', ['action' => 'deleteShift'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/origem', ['action' => 'settings']);
    });
