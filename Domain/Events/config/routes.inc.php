<?php
/**
 * Events (agenda) module: routes.
 *
 * Every route names the feature 'events': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/agenda', [
        'plugin' => 'Events',
        'controller' => 'events',
        'action' => 'index',
        'feature' => 'events',
    ]);
