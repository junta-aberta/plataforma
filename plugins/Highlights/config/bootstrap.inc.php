<?php
/**
 * Highlights module: bootstrap.
 *
 * The path of the module's entry in the management menu, the review of the
 * highlights published for a long time without an end (panel of the
 * management), the «Destaque» place of the home page and the page with all of
 * them (/destaques, linked from it: no entry in the public menu).
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Home\FeaturedContent;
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

/**
 * The «Destaque» place of the home page: the first highlight on the site, in
 * the junta's order, with «Mais destaques (N)» when there are more (/destaques).
 */
    FeaturedContent::register('highlights', 'highlights', 10, function (): ?array {
        $table = TableRegistry::get('Highlights.Highlights');
        $first = $table->find('published')->first();
        if ($first === null) {
            return null;
        }
        $count = $table->find('published')->count();

        return [
            'title' => (string)$first->title,
            'url' => (string)$first->link_url,
            'label' => $first->label,
            'subtitle' => $first->subtitle,
            'external' => $first->isExternal(),
            'row' => $first,
            'key' => 'highlights:' . $first->id,
            'more' => $count > 1 ? ['url' => '/destaques', 'label' => sprintf('Mais destaques (%d)', $count)] : null,
        ];
    });
