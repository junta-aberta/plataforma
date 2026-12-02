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
