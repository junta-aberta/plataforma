<?php
/**
 * Rotas da aplicação. As rotas de cada domínio estão em Domain/<X>/config/routes.inc.php.
 *
 * @license EUPL-1.2
 */

namespace App\Config;

use Nata\Routing\Router;

/**
 * Página inicial da freguesia.
 */
    Router::connect('/', ['controller' => 'inicio', 'action' => 'index']);

/**
 * Ficheiros privados: só por aqui (confirma o tenant e a permissão).
 */
    Router::connect('/ficheiros/:uuid', ['controller' => 'ficheiros', 'action' => 'ver'], [
        'pass' => ['uuid'],
        'uuid' => '[0-9a-fA-F-]{36}',
    ]);
