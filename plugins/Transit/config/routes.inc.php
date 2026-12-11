<?php
/**
 * Transit module: routes.
 *
 * Every route names the feature 'transit': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/autocarros', ['plugin' => 'Transit', 'controller' => 'transit', 'feature' => 'transit'], function () {
        Router::connect('/', ['action' => 'index']);
    });

    Router::scope('/gestao/autocarros', ['prefix' => 'admin', 'plugin' => 'Transit', 'controller' => 'transit', 'feature' => 'transit'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/atualizar', ['action' => 'refresh']);
        Router::connect('/paragens/:id/escolher', ['action' => 'choose'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/paragens/:id/retirar', ['action' => 'unchoose'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/paragens/:id/principal', ['action' => 'main'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
