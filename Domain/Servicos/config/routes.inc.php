<?php
/**
 * Domínio Serviços: rotas.
 *
 * Todas as rotas indicam a feature 'servicos': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/servicos', [
        'plugin' => 'Servicos',
        'controller' => 'servicos',
        'action' => 'index',
        'feature' => 'servicos',
    ]);
