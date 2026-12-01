<?php
/**
 * Services module: routes.
 *
 * Every route names the feature 'services': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/servicos', [
        'plugin' => 'Services',
        'controller' => 'services',
        'action' => 'index',
        'feature' => 'services',
    ]);
