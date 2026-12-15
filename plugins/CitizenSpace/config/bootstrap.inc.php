<?php
/**
 * CitizenSpace module (Espaço Cidadão): bootstrap.
 *
 * The entries in the public and management menus, «Encontre também» and the
 * search (every service of the catalogue it offers, so that who looks for
 * «cartão de cidadão» finds that the junta does it).
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeLinks;
use App\Core\Installation\InstallationFiles;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use CitizenSpace\Model\Table\CitizenSpaces;
use CitizenSpace\Service\Catalogue;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * In the menu, once published (hidden, the page is a 404).
 */
    PublicMenu::addProvider('services', 'citizen_space', 12, fn (): array => TableRegistry::get('CitizenSpace.CitizenSpaces')->find('published')->count() > 0 ? [['label' => 'Espaço Cidadão', 'url' => '/espaco-cidadao']] : []);
    Configure::write('Features.adminUrls.citizen_space', '/gestao/espaco-cidadao');
    Configure::write('Features.adminGroups.citizen_space', 'services');

/**
 * The logo of the network, the same for every junta and never in the repository
 * (a mark of the ARTE): set once for the installation with installation_file.
 */
    InstallationFiles::register(CitizenSpaces::LOGO_KEY, 'Logótipo do Espaço Cidadão', 'O logótipo da Rede de Espaços Cidadão, mostrado ao lado do título da página /espaco-cidadao de todas as freguesias com o módulo. PNG, JPEG ou WebP, de preferência com fundo transparente; use-o só com a autorização da ARTE, I.P.');

/**
 * «Encontre também»: the Espaço Cidadão, once published.
 */
    HomeLinks::register('citizen_space', 'citizen_space', 56, function (): array {
        $space = TableRegistry::get('CitizenSpace.CitizenSpaces')->find('published')->first();
        if ($space === null) {
            return [];
        }

        return [['label' => 'Espaço Cidadão', 'description' => 'Serviços do Estado tratados na junta: Cartão de Cidadão, Segurança Social, Finanças, Saúde e outros.', 'url' => '/espaco-cidadao']];
    });

/**
 * Search: the services of the catalogue the published Espaço Cidadão offers
 * (and the other services it lists), each a link to its place on the page.
 */
    SearchProviders::register('espaco-cidadao', 'Espaço Cidadão', 'citizen_space', function (array $words, int $limit): array {
        $space = TableRegistry::get('CitizenSpace.CitizenSpaces')->find('published')->first();
        if ($space === null) {
            return [];
        }
        $results = [];
        $services = Catalogue::services();
        foreach ($space->serviceKeys() as $key) {
            $service = $services[$key];
            if (SearchProviders::matchesAll($words, $service['name'] . ' ' . $service['entity_label'])) {
                $results[] = ['title' => $service['name'], 'url' => '/espaco-cidadao#servico-' . $key, 'excerpt' => 'No Espaço Cidadão da junta · ' . $service['entity_label'], 'date' => null];
            }
        }
        foreach ($space->otherServices() as $other) {
            if (SearchProviders::matchesAll($words, $other)) {
                $results[] = ['title' => $other, 'url' => '/espaco-cidadao#outros-servicos', 'excerpt' => 'No Espaço Cidadão da junta', 'date' => null];
            }
        }

        return array_slice($results, 0, $limit);
    });
