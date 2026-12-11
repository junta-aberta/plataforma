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

use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    // Each published page is an entry of "A Freguesia" (the institutional pages).
    PublicMenu::addProvider('freguesia', 'pages', 10, function (): array {
        $entries = [];
        foreach (TableRegistry::get('Pages.Pages')->find('published')->limit(8)->toArray() as $page) {
            $entries[] = ['label' => (string)$page->title, 'url' => '/paginas/' . $page->slug];
        }

        return $entries;
    });
    Configure::write('Features.adminUrls.pages', '/gestao/paginas');
    Configure::write('Features.adminGroups.pages', 'content');

    // «Encontre também» on the home page: the published pages, with the
    // beginning of the text as the description.
    HomeLinks::register('pages', 'pages', 40, function (): array {
        $links = [];
        foreach (TableRegistry::get('Pages.Pages')->find('published')->limit(8)->toArray() as $page) {
            $text = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$page->body)));
            $links[] = ['label' => (string)$page->title, 'description' => mb_strimwidth($text, 0, 110, '…'), 'url' => '/paginas/' . $page->slug];
        }

        return $links;
    });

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
