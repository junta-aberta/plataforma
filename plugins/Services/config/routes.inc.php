<?php
/**
 * Services module: routes.
 *
 * Every route names the feature 'services': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware). The fixed paths come
 * before /servicos/:slug (Services::RESERVED_SLUGS are never a service's slug).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/servicos', ['plugin' => 'Services', 'controller' => 'services', 'feature' => 'services'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/enviado', ['action' => 'sent']);
        Router::connect('/pedidos', ['action' => 'requests']);
        Router::connect('/pedidos/:id', ['action' => 'request'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/acompanhar/:token', ['action' => 'follow'], ['pass' => ['token'], 'token' => '[A-Za-z0-9_-]{43}']);
        Router::connect('/verificar', ['action' => 'verify']);
        Router::connect('/verificar/:code', ['action' => 'verify'], ['pass' => ['code'], 'code' => '[A-Za-z0-9-]{12,14}']);
        Router::connect('/:slug', ['action' => 'view'], ['pass' => ['slug'], 'slug' => '[a-z0-9-]+']);
        Router::connect('/:slug/pedir', ['action' => 'apply'], ['pass' => ['slug'], 'slug' => '[a-z0-9-]+']);
        Router::connect('/:slug/pedir/:step', ['action' => 'apply'], ['pass' => ['slug', 'step'], 'slug' => '[a-z0-9-]+', 'step' => 'dados|pedido|testemunhas|rever']);
    });

    Router::scope('/gestao/servicos', ['prefix' => 'admin', 'plugin' => 'Services', 'controller' => 'services', 'feature' => 'services'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/modelos', ['action' => 'templates']);
        Router::connect('/assinatura', ['action' => 'signature']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/campos/novo', ['action' => 'addField'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/campos/:id/editar', ['action' => 'editField'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/campos/:id/apagar', ['action' => 'deleteField'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/campos/:id/:direction', ['action' => 'moveField'], ['pass' => ['id', 'direction'], 'id' => '[0-9]+', 'direction' => 'subir|descer']);
    });

    Router::scope('/gestao/servicos/pedidos', ['prefix' => 'admin', 'plugin' => 'Services', 'controller' => 'service_requests', 'feature' => 'services'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/:check', ['action' => 'check'], ['pass' => ['id', 'check'], 'id' => '[0-9]+', 'check' => 'identidade|testemunhas']);
        Router::connect('/:id/:check/anular', ['action' => 'undoCheck'], ['pass' => ['id', 'check'], 'id' => '[0-9]+', 'check' => 'identidade|testemunhas']);
        Router::connect('/:id/emitir', ['action' => 'issue'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/concluir', ['action' => 'conclude'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });
