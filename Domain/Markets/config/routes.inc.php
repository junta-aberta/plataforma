<?php
/**
 * Markets module (fairs and markets): routes.
 *
 * Every route names the feature 'markets': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/feiras', ['plugin' => 'Markets', 'controller' => 'markets', 'feature' => 'markets'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/enviada', ['action' => 'sent']);
        Router::connect('/acompanhar/:token', ['action' => 'follow'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
        Router::connect('/:slug', ['action' => 'view'], ['pass' => ['slug'], 'slug' => '[a-z0-9-]+']);
    });

    Router::scope('/gestao/feiras', ['prefix' => 'admin', 'plugin' => 'Markets', 'feature' => 'markets'], function () {
        Router::connect('/', ['controller' => 'markets', 'action' => 'index']);
        Router::connect('/nova', ['controller' => 'markets', 'action' => 'add']);
        Router::connect('/:id', ['controller' => 'markets', 'action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/editar', ['controller' => 'markets', 'action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['controller' => 'markets', 'action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/datas/nova', ['controller' => 'markets', 'action' => 'addDate'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/bancas/novas', ['controller' => 'markets', 'action' => 'addStalls'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/aviso', ['controller' => 'markets', 'action' => 'notice'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/datas/:id/editar', ['controller' => 'markets', 'action' => 'editDate'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/datas/:id/apagar', ['controller' => 'markets', 'action' => 'deleteDate'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/bancas/:id/apagar', ['controller' => 'markets', 'action' => 'deleteStall'], ['pass' => ['id'], 'id' => '[0-9]+']);

        Router::connect('/candidaturas', ['controller' => 'market_applications', 'action' => 'index']);
        Router::connect('/candidaturas/:id', ['controller' => 'market_applications', 'action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/candidaturas/:id/banca', ['controller' => 'market_applications', 'action' => 'stall'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
