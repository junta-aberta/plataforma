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

use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'orgaos', 20, 'Órgãos da freguesia', '/orgaos');
    Configure::write('Features.adminUrls.orgaos', '/gestao/orgaos');
    Configure::write('Features.adminGroups.orgaos', 'freguesia');

    // Home page: the first paragraph of the president's message of the
    // current term, when the junta chose to show it, signed by the president.
    HomeSections::register('orgaos.message', 'orgaos', 35, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'message.tpl', function () {
        $term = TableRegistry::get('Orgaos.OfficeTerms')->current();
        if ($term === null || !$term->president_message_on_home || $term->messageParagraphs() === []) {
            return null;
        }
        $paragraphs = $term->messageParagraphs();

        return [
            'excerpt' => $paragraphs[0],
            'has_more' => count($paragraphs) > 1,
            'president' => TableRegistry::get('Orgaos.OrgaoMembers')->president((int)$term->id),
        ];
    });

    // Privacy policy: the members of the orgaos published on the site.
    PrivacyNotices::register('orgaos', 'orgaos', 50, fn (): array => [
        'title' => 'Membros dos órgãos da freguesia',
        'data' => 'Nome, cargo, pelouros e, se a junta a publicar, a fotografia dos membros da junta e da assembleia de freguesia.',
        'purpose' => 'Dar a conhecer quem exerce cada cargo e as suas responsabilidades.',
        'basis' => 'Cumprimento de obrigações legais de transparência e exercício de funções de interesse público (artigo 6.º, n.º 1, alíneas c) e e), do RGPD).',
        'retention' => 'Durante o mandato e, depois, como registo histórico da composição dos órgãos, até a junta o apagar.',
    ]);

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
