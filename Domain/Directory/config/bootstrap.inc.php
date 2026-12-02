<?php
/**
 * Directory module: bootstrap.
 *
 * The categories, the paths of the module's entries in the public and
 * management menus and its section of the home page ("Contactos úteis").
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.directory', '/diretorio');
    Configure::write('Features.adminUrls.directory', '/gestao/diretorio');

    // Stored value => label, in the order they are shown; the same for every junta.
    Configure::write('Directory.categories', [
        'emergency' => 'Emergência',
        'useful' => 'Contactos úteis',
        'health' => 'Saúde',
        'pharmacy' => 'Farmácias',
        'school' => 'Escolas',
        'association' => 'Instituições e associações',
        'other' => 'Outros',
    ]);

    HomeSections::register('directory', 'directory', 50, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $items = TableRegistry::get('Directory.DirectoryEntries')->find('published')->andWhere(['DirectoryEntries.on_home' => 1])->limit(8)->toArray();

        return $items === [] ? null : ['items' => $items];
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
