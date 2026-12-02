<?php
/**
 * Orgaos (the freguesia's governing bodies) module: bootstrap.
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

    Configure::write('Features.urls.orgaos', '/orgaos');
    Configure::write('Features.adminUrls.orgaos', '/gestao/orgaos');

/**
 * Search: the members of the orgaos in the current term (name, role, pelouros).
 */
    SearchProviders::register('orgaos', 'Órgãos', 'orgaos', function (array $words, int $limit): array {
        $term = TableRegistry::get('Orgaos.OfficeTerms')->current();
        if ($term === null) {
            return [];
        }
        $results = [];
        $items = TableRegistry::get('Orgaos.OrgaoMembers')->find()
            ->where(['OrgaoMembers.office_term_id' => (int)$term->id])
            ->andWhere(SearchProviders::conditions($words, ['OrgaoMembers.name', 'OrgaoMembers.role', 'OrgaoMembers.responsibilities']))
            ->order(['OrgaoMembers.orgao' => 'DESC', 'OrgaoMembers.position' => 'ASC'])
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->name, 'url' => '/orgaos', 'excerpt' => $item->role . ', ' . $item->orgaoLabel(), 'date' => null];
        }

        return $results;
    });
