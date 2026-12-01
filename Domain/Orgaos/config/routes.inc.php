<?php
/**
 * Orgaos (the freguesia's governing bodies) module: routes.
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
