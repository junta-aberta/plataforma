<?php
/**
 * Activity module: routes.
 *
 * Every route names the feature 'activity': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/atividade', ['plugin' => 'Activity', 'controller' => 'activity', 'feature' => 'activity'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });

    Router::scope('/gestao/atividade', ['prefix' => 'admin', 'plugin' => 'Activity', 'controller' => 'activity', 'feature' => 'activity'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/facebook', ['action' => 'facebook'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
