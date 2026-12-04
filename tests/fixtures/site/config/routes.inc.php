<?php
/**
 * Paths of the test site, mounted by the platform on the site host
 * (App\Core\Site\SiteArea::routes(), inside Router::scope(host, ['plugin' => 'Site'])).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/', ['controller' => 'pages', 'action' => 'home']);
    Router::connect('/sobre', ['controller' => 'pages', 'action' => 'about']);
