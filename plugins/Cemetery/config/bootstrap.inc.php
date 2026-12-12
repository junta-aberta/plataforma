<?php
/**
 * Cemetery module: bootstrap.
 *
 * The limits of the public search, the notice of the concessions ending soon,
 * the menu entries, the search of the cemeteries and the privacy notice.
 *
 * @license EUPL-1.2
 */

use App\Core\Privacy\PrivacyNotices;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('services', 'cemetery', 40, 'Cemitério', '/cemiterio');

    // «Encontre também» on the home page.
    HomeLinks::register('cemetery', 'cemetery', 60, HomeLinks::page('Cemitério', 'O horário, os contactos e onde está sepultado quem procura.', '/cemiterio'));
    Configure::write('Features.adminUrls.cemetery', '/gestao/cemiterio');
    Configure::write('Features.adminGroups.cemetery', 'services');

    Configure::write('Cemetery', [
        // Searches of where a person is buried, per IP (the list of the buried
        // must not be copied in bulk).
        'searchLimitPerIp' => ['count' => 60, 'seconds' => 3600],
        'searchResults' => 30,
        // Days before the end of a temporary concession it shows in the
        // management overview.
        'endingNoticeDays' => 90,
    ]);

/**
 * The search (/pesquisa) finds the published cemeteries (never the people
 * buried in them: that search is on /cemiterio, limited per IP).
 */
    SearchProviders::register('cemiterio', 'Cemitério', 'cemetery', function (array $words, int $limit): array {
        $results = [];
        $cemeteries = TableRegistry::get('Cemetery.Cemeteries')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Cemeteries.name', 'Cemeteries.address', 'Cemeteries.description']))
            ->limit($limit)->toArray();
        foreach ($cemeteries as $cemetery) {
            $results[] = ['title' => (string)$cemetery->name, 'url' => '/cemiterio', 'excerpt' => SearchProviders::excerpt($cemetery->description ?: $cemetery->address), 'date' => null];
        }

        return $results;
    });

/**
 * Privacy policy: the holders of the concessions and the record of the burials.
 */
    PrivacyNotices::register('cemetery', 'cemetery', 60, fn (): array => [
        'title' => 'Cemitério',
        'data' => 'Dos titulares das concessões: nome, NIF, morada, telefone e email. Das pessoas sepultadas: nome, datas de nascimento, de óbito e da inumação, a agência funerária e, quando acontece, a exumação ou a trasladação.',
        'purpose' => 'Gerir as sepulturas e as concessões do cemitério e cumprir as obrigações de registo da junta. Nos cemitérios em que a junta o permite, qualquer pessoa pode procurar no site onde está sepultada alguém (nome, anos de nascimento e de óbito e sepultura); os titulares das concessões nunca aparecem no site.',
        'basis' => 'Exercício de funções de interesse público da junta (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => 'Os registos do cemitério são permanentes: as concessões e as inumações fazem parte do arquivo da junta.',
    ]);
