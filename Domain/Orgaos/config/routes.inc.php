<?php
/**
 * Domínio Órgãos: rotas.
 *
 * Todas as rotas indicam a feature 'orgaos': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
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
