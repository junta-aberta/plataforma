<?php
/**
 * Documents module: routes.
 *
 * Every route names the feature 'documents': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/documentos', [
        'plugin' => 'Documents',
        'controller' => 'documents',
        'action' => 'index',
        'feature' => 'documents',
    ]);
