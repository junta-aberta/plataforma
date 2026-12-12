<?php
/**
 * Directory module: bootstrap.
 *
 * The categories, the paths of the module's entries in the public and
 * management menus and its sections of the home page («Contactos úteis» and
 * «Serviços públicos online»).
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('contact', 'directory', 20, 'Contactos úteis', '/diretorio');
    Configure::write('Features.adminUrls.directory', '/gestao/diretorio');
    Configure::write('Features.adminGroups.directory', 'freguesia');

    // Stored value => label, in the order they are shown; the same for every junta.
    Configure::write('Directory.categories', [
        'emergency' => 'Emergência',
        'useful' => 'Contactos úteis',
        'public_services' => 'Serviços públicos',
        'health' => 'Saúde',
        'pharmacy' => 'Farmácias',
        'school' => 'Escolas',
        'business' => 'Comércio e empresas',
        'association' => 'Instituições e associações',
        'other' => 'Outros',
    ]);

    // «Encontre também» on the home page: the useful contacts and, when there
    // are any, the public services online (Finanças, Segurança Social, ...).
    HomeLinks::register('directory', 'directory', 10, HomeLinks::page('Contactos úteis', 'Farmácias, bombeiros, GNR, centro de saúde e emergência.', '/diretorio'));
    HomeLinks::register('directory.public_services', 'directory', 55, function (): array {
        $count = TableRegistry::get('Directory.DirectoryEntries')->find('published')
            ->andWhere(['DirectoryEntries.category' => 'public_services', 'DirectoryEntries.website IS NOT' => null])
            ->count();

        return $count === 0 ? [] : [['label' => 'Serviços públicos online', 'description' => 'Os sites do Estado a que mais se recorre: Finanças, Segurança Social, saúde.', 'url' => '/diretorio?categoria=public_services']];
    });

/**
 * Search: the published entries of the directory (name, description, address).
 */
    SearchProviders::register('diretorio', 'Diretório', 'directory', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('Directory.DirectoryEntries')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['DirectoryEntries.name', 'DirectoryEntries.description', 'DirectoryEntries.address']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $details = array_filter([$item->categoryLabel(), $item->phone ? 'Telefone ' . $item->phone : null, $item->address]);
            $results[] = ['title' => (string)$item->name, 'url' => '/diretorio?categoria=' . $item->category, 'excerpt' => implode(' · ', $details), 'date' => null];
        }

        return $results;
    });
