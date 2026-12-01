<?php
/**
 * Issues (reported problems) module: routes.
 *
 * Every route names the feature 'issues': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/ocorrencias', [
        'plugin' => 'Issues',
        'controller' => 'issues',
        'action' => 'index',
        'feature' => 'issues',
    ]);
