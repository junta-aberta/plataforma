<?php
/**
 * Places module (locais de interesse): bootstrap.
 *
 * The entries in the public and management menus and the search.
 *
 * @license EUPL-1.2
 */

use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'places', 15, 'Locais de interesse', '/locais');
    Configure::write('Features.adminUrls.places', '/gestao/locais');
    Configure::write('Features.adminGroups.places', 'content');

/**
 * Search: the published places, by the name, the summary, the text and the
 * address.
 */
    SearchProviders::register('locais', 'Locais de interesse', 'places', function (array $words, int $limit): array {
        $results = [];
        $places = TableRegistry::get('Places.Places')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Places.name', 'Places.summary', 'Places.description', 'Places.address']))
            ->limit($limit)->toArray();
        foreach ($places as $place) {
            $results[] = ['title' => (string)$place->name, 'url' => $place->url(), 'excerpt' => SearchProviders::excerpt($place->excerpt()), 'date' => null];
        }

        return $results;
    });
