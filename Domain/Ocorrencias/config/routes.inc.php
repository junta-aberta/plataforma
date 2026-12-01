<?php
/**
 * Domínio Ocorrências: rotas.
 *
 * Todas as rotas indicam a feature 'ocorrencias': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/ocorrencias', [
        'plugin' => 'Ocorrencias',
        'controller' => 'ocorrencias',
        'action' => 'index',
        'feature' => 'ocorrencias',
    ]);
