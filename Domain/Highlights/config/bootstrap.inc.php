<?php
/**
 * Highlights module: bootstrap.
 *
 * The path of the module's entry in the management menu and its section of the
 * home page, right below the main tasks (no entry in the public menu: it has no
 * page of its own).
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeSections;
use Domain\Highlights\Model\Table\Highlights;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.highlights', '/gestao/destaques');
    Configure::write('Features.adminGroups.highlights', 'content');

    HomeSections::register('highlights', 'highlights', 15, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $items = TableRegistry::get('Highlights.Highlights')->find('published')->limit(7)->toArray();

        return $items === [] ? null : Highlights::forHomePage($items);
    }, HomeSections::REGION_WIDE);
