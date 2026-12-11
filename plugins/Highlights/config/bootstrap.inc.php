<?php
/**
 * Highlights module: bootstrap.
 *
 * The path of the module's entry in the management menu, the review of the
 * highlights published for a long time without an end (panel of the
 * management) and its section of the home page, right below the main tasks
 * (no entry in the public menu: it has no page of its own).
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Home\FeaturedContent;
use App\Core\Home\HomeSections;
use Highlights\Model\Table\Highlights;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.adminUrls.highlights', '/gestao/destaques');
    Configure::write('Features.adminGroups.highlights', 'content');

    Configure::write('Highlights', [
        // A highlight published this many days ago without an end is shown
        // to the management to end or keep; "Manter" silences it for as many
        // days again.
        'reviewDays' => 30,
    ]);

    Attention::register('highlights.review', 'highlights', 40, function (): ?array {
        $highlights = TableRegistry::get('Highlights.Highlights')->find('toReview')->toArray();
        if ($highlights === []) {
            return null;
        }
        $days = (int)Configure::read('Highlights.reviewDays');
        $items = [];
        foreach ($highlights as $highlight) {
            $items[] = ['title' => (string)$highlight->title, 'url' => '/gestao/destaques#destaque-' . $highlight->id, 'meta' => 'sem data de fim'];
        }

        return [
            'title' => count($highlights) === 1 ? '1 destaque no site há mais de ' . $days . ' dias' : sprintf('%d destaques no site há mais de %d dias', count($highlights), $days),
            'icon' => 'clock',
            'text' => 'Sem data de fim, ficam na página inicial até alguém os tirar. Termine os que já passaram ou mantenha-os.',
            'items' => $items,
            'url' => '/gestao/destaques',
            'link' => 'Rever os destaques',
        ];
    });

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
