<?php
/**
 * Highlights module: bootstrap.
 *
 * The path of the module's entry in the management menu and its section at the
 * top of the home page (no entry in the public menu: it has no page of its own).
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.highlights', '/gestao/destaques');

    HomeSections::register('highlights', 'highlights', 15, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $items = TableRegistry::get('Highlights.Highlights')->find('published')->limit(6)->toArray();

        return $items === [] ? null : ['items' => $items];
    });
