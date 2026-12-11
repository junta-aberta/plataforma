<?php
/**
 * AcaoSocial module: routes (management only).
 *
 * Every route names the feature 'acao_social': with the feature disabled for
 * the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/gestao/acao-social', ['prefix' => 'admin', 'plugin' => 'AcaoSocial', 'controller' => 'acao_social', 'feature' => 'acao_social'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/novo', ['action' => 'add']);
        Router::connect('/numeros', ['action' => 'statistics']);
        Router::connect('/:id', ['action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:kind/:id/apagar', ['action' => 'deleteRecord'], ['pass' => ['kind', 'id'], 'kind' => 'apoio|contacto', 'id' => '[0-9]+']);
    });
