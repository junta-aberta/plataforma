<?php
/**
 * Giveaways module ("Dar e receber na freguesia"): routes.
 *
 * Every route names the feature 'giveaways': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/dar-e-receber', ['plugin' => 'Giveaways', 'controller' => 'giveaways', 'feature' => 'giveaways'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/oferecer', ['action' => 'offer']);
        Router::connect('/os-meus', ['action' => 'mine']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/estado', ['action' => 'status'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });

    Router::scope('/gestao/dar-e-receber', ['prefix' => 'admin', 'plugin' => 'Giveaways', 'controller' => 'giveaways', 'feature' => 'giveaways'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:id/moderar', ['action' => 'moderate'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
