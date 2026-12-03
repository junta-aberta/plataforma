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
use App\Core\Home\UpcomingDays;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'notices', 20, 'Avisos', '/avisos');
    Configure::write('Features.adminUrls.notices', '/gestao/avisos');

    // Urgent notices in force, at the top of the home page, above the main
    // tasks (hidden when there are none).
    HomeSections::register('notices', 'notices', 10, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $urgent = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(['Notices.urgent' => 1])
            ->toArray();

        return $urgent === [] ? null : ['items' => $urgent];
    }, HomeSections::REGION_ALERT);

    // Notices with a date, in "Próximos dias na freguesia" of the home page.
    UpcomingDays::register('notices', 'notices', function (int $limit): array {
        $items = [];
        foreach (TableRegistry::get('Notices.Notices')->find('current')->find('happening')->limit($limit)->toArray() as $notice) {
            $items[] = ['starts_at' => $notice->occurs_from, 'ends_at' => $notice->occurs_until, 'title' => (string)$notice->title, 'url' => '/avisos/' . $notice->id, 'kind' => 'notice'];
        }

        return $items;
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
