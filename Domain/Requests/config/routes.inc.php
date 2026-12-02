<?php
/**
 * Requests module (contact, suggestions and complaints): routes.
 *
 * Every route names the feature 'requests': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/contacto', ['plugin' => 'Requests', 'controller' => 'requests', 'feature' => 'requests'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/enviado', ['action' => 'sent']);
        Router::connect('/acompanhar/:token', ['action' => 'follow'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
    });

    Router::scope('/gestao/contacto', ['prefix' => 'admin', 'plugin' => 'Requests', 'controller' => 'requests', 'feature' => 'requests'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
