<?php
/**
 * Documents module: routes.
 *
 * Every route names the feature 'documents': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/documentos', [
        'plugin' => 'Documents',
        'controller' => 'documents',
        'action' => 'index',
        'feature' => 'documents',
    ]);

    Router::scope('/gestao/documentos', ['prefix' => 'admin', 'plugin' => 'Documents', 'controller' => 'documents', 'feature' => 'documents'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
