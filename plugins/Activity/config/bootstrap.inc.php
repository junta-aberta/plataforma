<?php
/**
 * Activity module: bootstrap.
 *
 * The entries in the public and management menus, the latest work on the home
 * page and the search.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'activity', 30, 'Atividade da junta', '/atividade');
    Configure::write('Features.adminUrls.activity', '/gestao/atividade');
    Configure::write('Features.adminGroups.activity', 'content');
    Configure::write('Features.adminShortcuts.activity', ['label' => 'Registar trabalho feito', 'url' => '/gestao/atividade/novo']);

/**
 * Home page: the latest three pieces of work, in the main column.
 */
    HomeSections::register('activity', 'activity', 25, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $entries = TableRegistry::get('Activity.ActivityEntries')->find('published')->limit(3)->toArray();

        return $entries === [] ? null : ['entries' => $entries];
    });

/**
 * Search: the published work, by its title, place and text.
 */
    SearchProviders::register('atividade', 'Atividade da junta', 'activity', function (array $words, int $limit): array {
        $results = [];
        $entries = TableRegistry::get('Activity.ActivityEntries')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['ActivityEntries.title', 'ActivityEntries.place', 'ActivityEntries.body']))
            ->limit($limit)->toArray();
        foreach ($entries as $entry) {
            $results[] = ['title' => $entry->title, 'url' => '/atividade/' . $entry->id, 'excerpt' => SearchProviders::excerpt($entry->excerpt()), 'date' => $entry->done_on];
        }

        return $results;
    });
