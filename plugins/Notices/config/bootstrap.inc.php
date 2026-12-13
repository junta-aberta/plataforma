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
use App\Core\Admin\SiteNow;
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
    // the management area: «Prolongar» opens the notice to change its end.
    Attention::register('notices.ending', 'notices', 20, function (int $userId): array {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $notices = TableRegistry::get('Notices.Notices')->find('current')
            ->andWhere(['Notices.ends_at IS NOT' => null, 'Notices.ends_at <=' => $now->modify('+7 days')->format('Y-m-d H:i:s')])
            ->order(['Notices.ends_at' => 'ASC'])
            ->toArray();
        $rows = [];
        foreach (array_slice($notices, 0, 3) as $notice) {
            $url = '/gestao/avisos/' . $notice->id . '/editar';
            $rows[] = Attention::row('review', 'notice', 'Aviso a sair do site', (string)$notice->title, $url, 'Sai ' . Content::format($notice->ends_at, 'weekday'), null, [['label' => 'Prolongar', 'url' => $url, 'sr' => ': «' . $notice->title . '»']]);
        }
        if (count($notices) > 3) {
            $left = count($notices) - 3;
            $rows[] = Attention::more('review', $left, $left === 1 ? 'e mais 1 aviso que sai esta semana' : sprintf('e mais %d avisos que saem esta semana', $left), '/gestao/avisos');
        }

        return $rows;
    });

    // «No site agora»: the notices in force and how many leave this week.
    SiteNow::register('notices', 'notices', 10, function (): ?array {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $table = TableRegistry::get('Notices.Notices');
        $count = $table->find('current')->count();
        if ($count === 0) {
            return ['label' => 'Avisos ativos', 'text' => 'Nenhum aviso', 'url' => '/gestao/avisos'];
        }
        $ending = $table->find('current')->andWhere(['Notices.ends_at IS NOT' => null, 'Notices.ends_at <=' => $now->modify('+7 days')->format('Y-m-d H:i:s')])->count();

        return [
            'label' => 'Avisos ativos',
            'text' => $count === 1 ? '1 aviso' : sprintf('%d avisos', $count),
            'url' => '/gestao/avisos',
            'detail' => $ending === 0 ? null : ($ending === 1 ? '1 sai nos próximos 7 dias' : sprintf('%d saem nos próximos 7 dias', $ending)),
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
