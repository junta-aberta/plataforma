<?php
/**
 * Correspondence module: routes (management only).
 *
 * Every route names the feature 'correspondence': with the feature disabled
 * for the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/gestao/correspondencia', ['prefix' => 'admin', 'plugin' => 'Correspondence', 'controller' => 'correspondence', 'feature' => 'correspondence'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/exportar', ['action' => 'export']);
        Router::connect('/:id', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/lembrar', ['action' => 'remind'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
