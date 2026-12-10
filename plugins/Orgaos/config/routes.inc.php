<?php
/**
 * Orgaos module: routes.
 *
 * Every route names the feature 'orgaos': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/orgaos', [
        'plugin' => 'Orgaos',
        'controller' => 'orgaos',
        'action' => 'index',
        'feature' => 'orgaos',
    ]);

    Router::scope('/gestao/orgaos', ['prefix' => 'admin', 'plugin' => 'Orgaos', 'controller' => 'orgaos', 'feature' => 'orgaos'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/mandatos/novo', ['action' => 'addTerm']);
        Router::connect('/mandatos/:id', ['action' => 'term'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/mandatos/:id/editar', ['action' => 'editTerm'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/mandatos/:id/mensagem', ['action' => 'message'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/mandatos/:id/membros/novo', ['action' => 'addMember'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/membros/:id/editar', ['action' => 'editMember'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/membros/:id/apagar', ['action' => 'deleteMember'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
