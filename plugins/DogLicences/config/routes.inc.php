<?php
/**
 * DogLicences module: routes (management only).
 *
 * Every route names the feature 'dog_licences': with the feature disabled
 * for the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/gestao/licencas-caes', ['prefix' => 'admin', 'plugin' => 'DogLicences', 'controller' => 'dog_licences', 'feature' => 'dog_licences'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/:id', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/averbar', ['action' => 'record'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
