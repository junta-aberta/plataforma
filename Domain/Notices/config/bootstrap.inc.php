<?php
/**
 * Notices module: bootstrap.
 *
 * Here the module registers what it needs in the core (e.g. the access
 * policies of its private files, FilePolicy::register()), the path of its
 * entry in the public menu (the same path as its index route) and its section
 * of the home page.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.notices', '/avisos');
    Configure::write('Features.adminUrls.notices', '/gestao/avisos');

    // Urgent notices in force, at the top of the home page (hidden when there are none).
    HomeSections::register('notices', 'notices', 10, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $urgent = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(['Notices.urgent' => 1])
            ->toArray();

        return $urgent === [] ? null : ['items' => $urgent];
    });

/**
 * Search: the notices in force (title and text).
 */
    SearchProviders::register('avisos', 'Avisos', 'notices', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(SearchProviders::conditions($words, ['Notices.title', 'Notices.body']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/avisos/' . $item->id, 'excerpt' => SearchProviders::excerpt($item->body), 'date' => $item->starts_at];
        }

        return $results;
    });
