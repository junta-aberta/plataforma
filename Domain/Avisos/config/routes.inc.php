<?php
/**
 * Domínio Avisos: rotas.
 *
 * Todas as rotas indicam a feature 'avisos': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/avisos', [
        'plugin' => 'Avisos',
        'controller' => 'avisos',
        'action' => 'index',
        'feature' => 'avisos',
    ]);
