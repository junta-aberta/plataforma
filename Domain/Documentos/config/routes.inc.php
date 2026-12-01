<?php
/**
 * Domínio Documentos: rotas.
 *
 * Todas as rotas indicam a feature 'documentos': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/documentos', [
        'plugin' => 'Documentos',
        'controller' => 'documentos',
        'action' => 'index',
        'feature' => 'documentos',
    ]);
