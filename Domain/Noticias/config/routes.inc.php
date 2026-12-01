<?php
/**
 * Domínio Notícias: rotas.
 *
 * Todas as rotas indicam a feature 'noticias': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/noticias', [
        'plugin' => 'Noticias',
        'controller' => 'noticias',
        'action' => 'index',
        'feature' => 'noticias',
    ]);
