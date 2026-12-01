<?php
/**
 * Domínio Páginas: rotas.
 *
 * Todas as rotas indicam a feature 'paginas': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/paginas', [
        'plugin' => 'Paginas',
        'controller' => 'paginas',
        'action' => 'index',
        'feature' => 'paginas',
    ]);
