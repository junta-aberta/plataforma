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
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'news', 10, 'Notícias', '/noticias');
    Configure::write('Features.adminUrls.news', '/gestao/noticias');
    Configure::write('Features.adminGroups.news', 'content');
    Configure::write('Features.adminShortcuts.news', ['label' => 'Nova notícia', 'url' => '/gestao/noticias/nova']);

    HomeSections::register('news', 'news', 20, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        return [
            'items' => TableRegistry::get('News.NewsItems')->find('published')->limit(4)->toArray(),
        ];
    });

/**
 * Search: the published news (title, summary and text).
 */
    SearchProviders::register('noticias', 'Notícias', 'news', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('News.NewsItems')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['NewsItems.title', 'NewsItems.summary', 'NewsItems.body']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/noticias/' . $item->slug, 'excerpt' => SearchProviders::excerpt($item->summary ?: $item->body), 'date' => $item->published_at];
        }

        return $results;
    });
