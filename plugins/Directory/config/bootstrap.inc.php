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

use App\Core\Content\PhoneNumbers;
use App\Core\Home\HomeSections;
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

    // "Contactos úteis", in the side column of the home page.
    HomeSections::register('directory', 'directory', 50, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $items = TableRegistry::get('Directory.DirectoryEntries')->find('published')
            ->andWhere(['DirectoryEntries.on_home' => 1, 'DirectoryEntries.category !=' => 'public_services'])
            ->limit(8)->toArray();
        if ($items === []) {
            return null;
        }
        $numbers = [];
        foreach ($items as $entry) {
            if ((string)$entry->phone !== '') {
                $numbers[(string)$entry->name] = (string)$entry->phone;
            }
        }

        return ['items' => $items, 'call_note' => PhoneNumbers::listNote($numbers)];
    }, HomeSections::REGION_ASIDE);

    // «Serviços públicos online», below it: the public services marked for the
    // home page, each a link to its site (Finanças, Segurança Social, ...).
    HomeSections::register('directory.public_services', 'directory', 55, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'public_services.tpl', function () {
        $items = TableRegistry::get('Directory.DirectoryEntries')->find('published')
            ->andWhere(['DirectoryEntries.on_home' => 1, 'DirectoryEntries.category' => 'public_services', 'DirectoryEntries.website IS NOT' => null])
            ->limit(10)->toArray();

        return $items === [] ? null : ['items' => $items];
    }, HomeSections::REGION_ASIDE);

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
