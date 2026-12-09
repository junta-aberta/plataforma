<?php
/**
 * Cemetery module: routes.
 *
 * Every route names the feature 'cemetery': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/cemiterio', ['plugin' => 'Cemetery', 'controller' => 'cemetery', 'action' => 'index', 'feature' => 'cemetery']);

    Router::scope('/gestao/cemiterio', ['prefix' => 'admin', 'plugin' => 'Cemetery', 'feature' => 'cemetery'], function () {
        Router::connect('/', ['controller' => 'cemetery', 'action' => 'index']);

        Router::connect('/cemiterios', ['controller' => 'cemeteries', 'action' => 'index']);
        Router::connect('/cemiterios/novo', ['controller' => 'cemeteries', 'action' => 'add']);
        Router::connect('/cemiterios/:id/editar', ['controller' => 'cemeteries', 'action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/cemiterios/:id/apagar', ['controller' => 'cemeteries', 'action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/cemiterios/:id/horario', ['controller' => 'cemeteries', 'action' => 'hours'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/cemiterios/:id/horario/dias-especiais', ['controller' => 'cemeteries', 'action' => 'specialDay'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/cemiterios/:id/horario/dias-especiais/:day/apagar', ['controller' => 'cemeteries', 'action' => 'deleteSpecialDay'], ['pass' => ['id', 'day'], 'id' => '[0-9]+', 'day' => '[0-9]+']);

        Router::connect('/sepulturas', ['controller' => 'plots', 'action' => 'index']);
        Router::connect('/sepulturas/nova', ['controller' => 'plots', 'action' => 'add']);
        Router::connect('/sepulturas/:id', ['controller' => 'plots', 'action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/sepulturas/:id/editar', ['controller' => 'plots', 'action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/sepulturas/:id/apagar', ['controller' => 'plots', 'action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/sepulturas/:id/concessoes/nova', ['controller' => 'plots', 'action' => 'addConcession'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/sepulturas/:id/inumacoes/nova', ['controller' => 'plots', 'action' => 'addBurial'], ['pass' => ['id'], 'id' => '[0-9]+']);

        Router::connect('/concessoes/:id/editar', ['controller' => 'plots', 'action' => 'editConcession'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/concessoes/:id/apagar', ['controller' => 'plots', 'action' => 'deleteConcession'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/inumacoes/:id/editar', ['controller' => 'plots', 'action' => 'editBurial'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/inumacoes/:id/apagar', ['controller' => 'plots', 'action' => 'deleteBurial'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
