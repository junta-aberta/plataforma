<?php
/**
 * Allotments module (community gardens): routes.
 *
 * Every route names the feature 'allotments': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/hortas', ['plugin' => 'Allotments', 'controller' => 'allotments', 'feature' => 'allotments'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/enviada', ['action' => 'sent']);
        Router::connect('/acompanhar/:token', ['action' => 'follow'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
    });

    Router::scope('/gestao/hortas', ['prefix' => 'admin', 'plugin' => 'Allotments', 'feature' => 'allotments'], function () {
        Router::connect('/', ['controller' => 'gardens', 'action' => 'index']);
        Router::connect('/nova', ['controller' => 'gardens', 'action' => 'add']);
        Router::connect('/:id', ['controller' => 'gardens', 'action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/editar', ['controller' => 'gardens', 'action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['controller' => 'gardens', 'action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/talhoes/novos', ['controller' => 'gardens', 'action' => 'addPlots'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/aviso', ['controller' => 'gardens', 'action' => 'notice'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/talhoes/:id/apagar', ['controller' => 'gardens', 'action' => 'deletePlot'], ['pass' => ['id'], 'id' => '[0-9]+']);

        Router::connect('/candidaturas', ['controller' => 'allotment_applications', 'action' => 'index']);
        Router::connect('/candidaturas/:id', ['controller' => 'allotment_applications', 'action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/candidaturas/:id/talhao', ['controller' => 'allotment_applications', 'action' => 'assign'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/candidaturas/:id/libertar', ['controller' => 'allotment_applications', 'action' => 'release'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
