<?php
/**
 * Weather module (forecast, IPMA warnings and fire danger): routes.
 *
 * Every route names the feature 'weather': with the feature disabled for the
 * tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/tempo', ['plugin' => 'Weather', 'controller' => 'weather', 'action' => 'index', 'feature' => 'weather']);
