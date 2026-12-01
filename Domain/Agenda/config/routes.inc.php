<?php
/**
 * Domínio Agenda: rotas.
 *
 * Todas as rotas indicam a feature 'agenda': com a feature desativada na
 * freguesia, devolvem 404 (middleware VerificarFeature).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::connect('/agenda', [
        'plugin' => 'Agenda',
        'controller' => 'agenda',
        'action' => 'index',
        'feature' => 'agenda',
    ]);
