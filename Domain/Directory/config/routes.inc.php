<?php
/**
 * Directory module: routes.
 *
 * Every route names the feature 'directory': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/diretorio', [
        'plugin' => 'Directory',
        'controller' => 'directory',
        'action' => 'index',
        'feature' => 'directory',
    ]);

    Router::scope('/gestao/diretorio', ['prefix' => 'admin', 'plugin' => 'Directory', 'controller' => 'directory', 'feature' => 'directory'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
