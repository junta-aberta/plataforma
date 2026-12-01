<?php
/**
 * Notices module: routes.
 *
 * Every route names the feature 'notices': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/avisos', [
        'plugin' => 'Notices',
        'controller' => 'notices',
        'action' => 'index',
        'feature' => 'notices',
    ]);

    Router::connect('/avisos/:id', [
        'plugin' => 'Notices',
        'controller' => 'notices',
        'action' => 'view',
        'feature' => 'notices',
    ], [
        'pass' => ['id'],
        'id' => '[0-9]+',
    ]);
