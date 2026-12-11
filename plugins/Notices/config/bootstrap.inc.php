<?php
/**
 * Notices module: bootstrap.
 *
 * Here the module registers what it needs in the core (e.g. the access
 * policies of its private files, FilePolicy::register()), the path of its
 * entry in the public menu (the same path as its index route) and its urgent
 * notices in the notices of the next days on the home page.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Home\NoticeStrip;
use App\Core\Home\UpcomingDays;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use App\View\Helper\Content;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'notices', 20, 'Avisos', '/avisos');
    Configure::write('Features.adminUrls.notices', '/gestao/avisos');
    Configure::write('Features.adminGroups.notices', 'content');
    Configure::write('Features.adminShortcuts.notices', ['label' => 'Novo aviso', 'url' => '/gestao/avisos/novo']);

    // Notices in force that leave the site in the next 7 days, on the home of
    // the management area (to extend them, if they still matter).
    Attention::register('notices.ending', 'notices', 20, function (): ?array {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $notices = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(['Notices.ends_at IS NOT' => null, 'Notices.ends_at <=' => $now->modify('+7 days')->format('Y-m-d H:i:s')])
            ->order(['Notices.ends_at' => 'ASC'])
            ->toArray();
        if ($notices === []) {
            return null;
        }
        $items = [];
        foreach ($notices as $notice) {
            $items[] = ['title' => (string)$notice->title, 'url' => '/gestao/avisos/' . $notice->id . '/editar', 'meta' => 'sai do site ' . Content::format($notice->ends_at, 'weekday')];
        }

        return [
            'title' => count($notices) === 1 ? '1 aviso sai do site esta semana' : sprintf('%d avisos saem do site esta semana', count($notices)),
            'icon' => 'notice',
            'items' => $items,
        ];
    });

    // Urgent notices in force, in the notices of the next days at the top of
    // the home page: when it happens (none: in force now) and the title.
    NoticeStrip::register('notices', 'notices', function (): array {
        $items = [];
        foreach (TableRegistry::get('Notices.Notices')->find('current')->andWhere(['Notices.urgent' => 1])->toArray() as $notice) {
            $items[] = ['kind' => 'Aviso urgente', 'tone' => 'urgent', 'title' => (string)$notice->title, 'url' => '/avisos/' . $notice->id, 'starts_at' => $notice->occurs_from, 'ends_at' => $notice->occurs_until];
        }

        return $items;
    });

    // Notices with a date, in "Próximos dias na freguesia" of the home page.
    UpcomingDays::register('notices', 'notices', function (int $limit): array {
        $items = [];
        foreach (TableRegistry::get('Notices.Notices')->find('current')->find('happening')->limit($limit)->toArray() as $notice) {
            $items[] = ['starts_at' => $notice->occurs_from, 'ends_at' => $notice->occurs_until, 'title' => (string)$notice->title, 'url' => '/avisos/' . $notice->id, 'kind' => 'notice'];
        }

        return $items;
    });

/**
 * Search: the notices in force (title and text).
 */
    SearchProviders::register('avisos', 'Avisos', 'notices', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(SearchProviders::conditions($words, ['Notices.title', 'Notices.body']))
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/avisos/' . $item->id, 'excerpt' => SearchProviders::excerpt($item->body), 'date' => $item->starts_at];
        }

        return $results;
    });
