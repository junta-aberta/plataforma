<?php
/**
 * Events (agenda) module: bootstrap.
 *
 * Here the module registers what it needs in the core (e.g. the access
 * policies of its private files, FilePolicy::register()), the path of its
 * entry in the public menu (the same path as its index route) and its section
 * of the home page.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.events', '/agenda');
    Configure::write('Features.adminUrls.events', '/gestao/agenda');

    HomeSections::register('events', 'events', 30, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        return [
            'items' => TableRegistry::get('Events.Events')->find('upcoming')->limit(3)->toArray(),
        ];
    });
