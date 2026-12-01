<?php
/**
 * Domínio Pedidos: rotas.
 *
 * Todas as rotas indicam a feature 'pedidos': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/pedidos', [
        'plugin' => 'Pedidos',
        'controller' => 'pedidos',
        'action' => 'index',
        'feature' => 'pedidos',
    ]);
