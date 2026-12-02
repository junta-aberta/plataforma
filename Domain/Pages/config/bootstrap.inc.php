<?php
/**
 * Pages module: bootstrap.
 *
 * Here the module registers what it needs in the core (e.g. the access
 * policies of its private files, FilePolicy::register()) and the path of its
 * entry in the public menu (the same path as its index route).
 *
 * @license EUPL-1.2
 */

use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.pages', '/paginas');
    Configure::write('Features.adminUrls.pages', '/gestao/paginas');

/**
 * Search: the published pages (title and text).
 */
    SearchProviders::register('paginas', 'Páginas', 'pages', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('Pages.Pages')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Pages.title', 'Pages.body']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/paginas/' . $item->slug, 'excerpt' => SearchProviders::excerpt($item->body), 'date' => null];
        }

        return $results;
    });
