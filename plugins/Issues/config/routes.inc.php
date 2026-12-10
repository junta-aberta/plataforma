<?php
/**
 * Issues (reported problems) module: routes.
 *
 * Every route names the feature 'issues': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/ocorrencias', ['plugin' => 'Issues', 'controller' => 'issues', 'feature' => 'issues'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'report']);
        Router::connect('/nova/:step', ['action' => 'report'], ['pass' => ['step'], 'step' => 'problema|contacto|rever']);
        Router::connect('/enviada', ['action' => 'sent']);
        Router::connect('/acompanhar/:token', ['action' => 'follow'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
    });

    Router::scope('/gestao/ocorrencias', ['prefix' => 'admin', 'plugin' => 'Issues', 'controller' => 'issues', 'feature' => 'issues'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
