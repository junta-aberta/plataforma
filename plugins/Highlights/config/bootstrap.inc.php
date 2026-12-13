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
use App\Core\Admin\SiteNow;
use App\Core\Home\FeaturedContent;
use App\View\Helper\Content;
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

    Attention::register('highlights.review', 'highlights', 40, function (int $userId): array {
        $days = (int)Configure::read('Highlights.reviewDays');
        $rows = [];
        foreach (TableRegistry::get('Highlights.Highlights')->find('toReview')->toArray() as $highlight) {
            $rows[] = Attention::row('review', 'image', sprintf('Destaque há mais de %d dias, sem data de fim', $days), (string)$highlight->title, '/gestao/destaques#destaque-' . $highlight->id, 'Publicado ' . Attention::age($highlight->published_at), null, [
                ['label' => 'Manter', 'url' => '/gestao/destaques/' . $highlight->id . '/manter', 'post' => true, 'sr' => ' o destaque «' . $highlight->title . '»'],
                ['label' => 'Terminar agora', 'url' => '/gestao/destaques/' . $highlight->id . '/terminar', 'post' => true, 'sr' => ' o destaque «' . $highlight->title . '»'],
            ]);
        }

        return $rows;
    });

/**
 * «No site agora»: the highlight of the home page (the first published) and
 * since when.
 */
    SiteNow::register('highlights', 'highlights', 20, function (): ?array {
        $table = TableRegistry::get('Highlights.Highlights');
        $first = $table->find('published')->first();
        if ($first === null) {
            return ['label' => 'Destaque', 'text' => 'Nenhum destaque', 'url' => '/gestao/destaques'];
        }
        $count = $table->find('published')->count();

        return [
            'label' => 'Destaque',
            'text' => (string)$first->title,
            'url' => '/gestao/destaques#destaque-' . $first->id,
            'detail' => implode(' · ', array_filter([$first->published_at !== null ? 'desde ' . Content::format($first->published_at, 'dayMonth') : null, $count > 1 ? ($count === 2 ? 'mais 1 destaque' : sprintf('mais %d destaques', $count - 1)) : null])),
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
