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

use App\Core\Home\FeaturedContent;
use App\Core\Home\HomeSections;
use Domain\Highlights\Model\Table\Highlights;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.highlights', '/gestao/destaques');
    Configure::write('Features.adminGroups.highlights', 'content');

    HomeSections::register('highlights', 'highlights', 15, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $items = TableRegistry::get('Highlights.Highlights')->find('published')->limit(7)->toArray();
        // Content of another module marked to be shown large (a news item):
        // it takes the large place, and the highlight marked large goes to the
        // grid.
        $featured = FeaturedContent::current();
        if ($items === [] && $featured === null) {
            return null;
        }
        $section = Highlights::forHomePage($items);
        if ($featured !== null && $section['large'] !== null) {
            array_unshift($section['grid'], $section['large']);
            $section['large'] = null;
        }

        return $section + ['featured' => $featured];
    }, HomeSections::REGION_WIDE);
