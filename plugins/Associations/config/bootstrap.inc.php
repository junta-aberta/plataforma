<?php
/**
 * Associations module (associações e instituições): bootstrap.
 *
 * The entries in the public and management menus and the search.
 *
 * @license EUPL-1.2
 */

use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'associations', 17, 'Associações e instituições', '/associacoes');
    Configure::write('Features.adminUrls.associations', '/gestao/associacoes');
    Configure::write('Features.adminGroups.associations', 'content');

/**
 * Search: the published associations, by the name, what they do, the text
 * and the seat. Without its own page, the result is its card on the list.
 */
    SearchProviders::register('associacoes', 'Associações e instituições', 'associations', function (array $words, int $limit): array {
        $results = [];
        $associations = TableRegistry::get('Associations.Associations')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Associations.name', 'Associations.summary', 'Associations.description', 'Associations.address']))
            ->limit($limit)->toArray();
        foreach ($associations as $association) {
            $results[] = ['title' => (string)$association->name, 'url' => $association->url(), 'excerpt' => SearchProviders::excerpt($association->excerpt()), 'date' => null];
        }

        return $results;
    });
