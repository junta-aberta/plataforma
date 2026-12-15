<?php
/**
 * CitizenSpace module (Espaço Cidadão): routes.
 *
 * Every route names the feature 'citizen_space': with the feature disabled
 * for the tenant, they return 404 (CheckFeature middleware).
 *
 * @license EUPL-1.2
 */

use Nata\Routing\Router;

    Router::scope('/espaco-cidadao', ['plugin' => 'CitizenSpace', 'controller' => 'citizen_space', 'feature' => 'citizen_space'], function () {
        Router::connect('/', ['action' => 'index']);
    });

    Router::scope('/gestao/espaco-cidadao', ['prefix' => 'admin', 'plugin' => 'CitizenSpace', 'controller' => 'citizen_space', 'feature' => 'citizen_space'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/horario', ['action' => 'hours']);
        Router::connect('/horario/dias-especiais', ['action' => 'specialDay']);
        Router::connect('/horario/dias-especiais/:day/apagar', ['action' => 'deleteSpecialDay'], ['pass' => ['day'], 'day' => '[0-9]+']);
    });
