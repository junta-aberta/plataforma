<?php
/**
 * News module: routes.
 *
 * Every route names the feature 'news': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/noticias', [
        'plugin' => 'News',
        'controller' => 'news',
        'action' => 'index',
        'feature' => 'news',
    ]);

    // RSS feed of the published news (News::feed()).
    Router::connect('/noticias.rss', [
        'plugin' => 'News',
        'controller' => 'news',
        'action' => 'feed',
        'feature' => 'news',
    ]);

    Router::scope('/gestao/noticias/categorias', ['prefix' => 'admin', 'plugin' => 'News', 'controller' => 'news_categories', 'feature' => 'news'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });

    Router::scope('/gestao/noticias', ['prefix' => 'admin', 'plugin' => 'News', 'controller' => 'news', 'feature' => 'news'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/pre-visualizar', ['action' => 'preview']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/pre-visualizar', ['action' => 'preview'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/guardar-rascunho', ['action' => 'autosave'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/lixo', ['action' => 'trash'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/repor', ['action' => 'restore'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/facebook', ['action' => 'facebook'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });

    Router::connect('/noticias/:slug', [
        'plugin' => 'News',
        'controller' => 'news',
        'action' => 'view',
        'feature' => 'news',
    ], [
        'pass' => ['slug'],
        'slug' => '[a-z0-9]+(?:-[a-z0-9]+)*',
    ]);
