<?php
/**
 * News module: bootstrap.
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

    Configure::write('Features.urls.news', '/noticias');
    Configure::write('Features.adminUrls.news', '/gestao/noticias');

    HomeSections::register('news', 'news', 20, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        return [
            'items' => TableRegistry::get('News.NewsItems')->find('published')->limit(3)->toArray(),
        ];
    });
