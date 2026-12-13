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

use App\Core\Admin\Attention;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use Pages\Model\Entity\Page;

    // The page of a section of the menu («Sobre a freguesia», «Sobre a junta»)
    // is the first entry of its submenu; the other published pages go at the
    // end of "A Freguesia" (the institutional pages).
    foreach (Page::MENU_SECTIONS as $section => $label) {
        PublicMenu::addProvider($section, 'pages', 5, function () use ($section, $label): array {
            $page = TableRegistry::get('Pages.Pages')->find('published')->andWhere(['Pages.menu_section' => $section])->first();

            return $page === null ? [] : [['label' => $label, 'url' => '/paginas/' . $page->slug, 'overview' => true]];
        });
    }
    PublicMenu::addProvider('freguesia', 'pages', 80, function (): array {
        $entries = [];
        foreach (TableRegistry::get('Pages.Pages')->find('published')->andWhere(['Pages.menu_section IS' => null])->toArray() as $page) {
            $entries[] = ['label' => (string)$page->title, 'url' => '/paginas/' . $page->slug];
        }

        return $entries;
    });

    // A submenu shows at most PublicMenu::MAX_ENTRIES: the management area
    // says which entries are left out (only pages can make a submenu longer).
    Attention::register('pages.menu', 'pages', 90, function (int $userId): array {
        $rows = [];
        foreach (PublicMenu::overflowing() as $group) {
            $title = sprintf('O menu «%s» tem %d entradas, mais do que %d: ficam de fora %s', $group['label'], $group['count'], PublicMenu::MAX_ENTRIES, '«' . implode('», «', $group['left_out']) . '»');
            $rows[] = Attention::row('review', 'warning', 'Menu do site', $title, '/gestao/paginas', null, null, [['label' => 'Ver as páginas', 'url' => '/gestao/paginas']]);
        }

        return $rows;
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
