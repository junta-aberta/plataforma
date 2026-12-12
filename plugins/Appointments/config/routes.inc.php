<?php
/**
 * Appointments module: routes.
 *
 * Every route names the feature 'appointments': with the feature disabled
 * for the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/marcar', ['plugin' => 'Appointments', 'controller' => 'appointments', 'feature' => 'appointments'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/enviada', ['action' => 'sent']);
        Router::connect('/:token', ['action' => 'manage'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
    });

    Router::scope('/gestao/marcacoes', ['prefix' => 'admin', 'plugin' => 'Appointments', 'controller' => 'appointments', 'feature' => 'appointments'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/configuracao', ['action' => 'settings']);
        Router::connect('/:id/estado', ['action' => 'status'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
