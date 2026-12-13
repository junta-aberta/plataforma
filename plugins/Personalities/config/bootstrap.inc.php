<?php
/**
 * Personalities module (personalidades): bootstrap.
 *
 * The entries in the public and management menus, the search and the
 * privacy notice (a living person is only shown with their consent).
 *
 * @license EUPL-1.2
 */

use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'personalities', 18, 'Personalidades', '/personalidades');
    Configure::write('Features.adminUrls.personalities', '/gestao/personalidades');
    Configure::write('Features.adminGroups.personalities', 'content');

/**
 * Search: the published personalities, by the name, who they were and the
 * biography. Without a page of their own, the result is their card.
 */
    SearchProviders::register('personalidades', 'Personalidades', 'personalities', function (array $words, int $limit): array {
        $results = [];
        $people = TableRegistry::get('Personalities.Personalities')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Personalities.name', 'Personalities.summary', 'Personalities.biography']))
            ->limit($limit)->toArray();
        foreach ($people as $person) {
            $results[] = ['title' => (string)$person->name, 'url' => $person->url(), 'excerpt' => SearchProviders::excerpt($person->excerpt()), 'date' => null];
        }

        return $results;
    });

/**
 * Privacy: the personalities are people, and a living one is only published
 * with their consent.
 */
    PrivacyNotices::register('personalities', 'personalities', 75, fn (): array => [
        'title' => 'Personalidades',
        'data' => 'O nome, os anos de nascimento e de morte, a fotografia e a biografia das pessoas que marcaram a freguesia.',
        'purpose' => 'Dar a conhecer a história e as pessoas da freguesia.',
        'basis' => 'Interesse público na divulgação da história da freguesia (artigo 6.º, n.º 1, alínea e), do RGPD) e, para uma pessoa viva, o consentimento dela (alínea a)), que pode retirar a qualquer momento pelos contactos desta página.',
        'retention' => 'Enquanto a junta a mantiver publicada; uma pessoa viva pode pedir à junta para a retirar a qualquer momento.',
    ]);
