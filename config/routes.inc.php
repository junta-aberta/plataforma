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
 * Contas das freguesias.
 */
    Router::connect('/entrar', ['controller' => 'conta', 'action' => 'entrar']);
    Router::connect('/sair', ['controller' => 'conta', 'action' => 'sair']);
    Router::connect('/definir-palavra-passe/:token', ['controller' => 'conta', 'action' => 'definirPalavraPasse'], [
        'pass' => ['token'],
        'token' => '[A-Za-z0-9_-]{43}',
    ]);
    Router::connect('/gestao', ['controller' => 'gestao', 'action' => 'index']);

/**
 * Administração da plataforma: só no host da plataforma (VerificarArea).
 */
    Router::connect('/plataforma', ['controller' => 'plataforma', 'action' => 'index', 'plataforma' => true]);
    Router::connect('/plataforma/entrar', ['controller' => 'plataforma', 'action' => 'entrar', 'plataforma' => true]);
    Router::connect('/plataforma/verificar', ['controller' => 'plataforma', 'action' => 'verificar', 'plataforma' => true]);
    Router::connect('/plataforma/configurar-2fa', ['controller' => 'plataforma', 'action' => 'configurar2fa', 'plataforma' => true]);
    Router::connect('/plataforma/sair', ['controller' => 'plataforma', 'action' => 'sair', 'plataforma' => true]);

/**
 * Ficheiros privados: só por aqui (confirma o tenant e a permissão).
 */
    Router::connect('/ficheiros/:uuid', ['controller' => 'ficheiros', 'action' => 'ver'], [
        'pass' => ['uuid'],
        'uuid' => '[0-9a-fA-F-]{36}',
    ]);
