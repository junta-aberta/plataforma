<?php
/**
 * Domínio Atestados: rotas.
 *
 * Todas as rotas indicam a feature 'atestados': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/atestados', [
        'plugin' => 'Atestados',
        'controller' => 'atestados',
        'action' => 'index',
        'feature' => 'atestados',
    ]);
