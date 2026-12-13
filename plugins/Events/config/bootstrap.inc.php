<?php
/**
 * Events (agenda) module: bootstrap.
 *
 * Here the module registers what it needs in the core (e.g. the access
 * policies of its private files, FilePolicy::register()), the path of its
 * entry in the public menu (the same path as its index route) and its next
 * events in "Próximos dias na freguesia" of the home page (UpcomingDays).
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\DayAgenda;
use App\Core\Home\UpcomingDays;
use App\Core\Hours\OpeningHours;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use App\View\Helper\Content;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('news', 'events', 30, 'Agenda', '/agenda');
    Configure::write('Features.adminUrls.events', '/gestao/agenda');
    Configure::write('Features.adminShortcuts.events', ['label' => 'Novo evento', 'url' => '/gestao/agenda/novo']);
    Configure::write('Features.adminGroups.events', 'content');
    // Kinds of an entry of the agenda: stored value => label, the same for every
    // junta; each is also a kind of UpcomingDays.
    Configure::write('Events.kinds', [
        'event' => 'Evento',
        'service' => 'Serviço com data',
    ]);

    UpcomingDays::register('events', 'events', function (int $limit): array {
        $items = [];
        foreach (TableRegistry::get('Events.Events')->find('upcoming')->limit($limit)->toArray() as $event) {
            $items[] = ['starts_at' => $event->starts_at, 'ends_at' => $event->ends_at, 'title' => (string)$event->title, 'url' => '/agenda/' . $event->id, 'place' => $event->location, 'kind' => $event->kind === 'service' ? 'service' : 'event'];
        }

        return $items;
    });

/**
 * Search: the events, future and past (title, place and description), newest first.
 */
    SearchProviders::register('agenda', 'Agenda', 'events', function (array $words, int $limit): array {
        $results = [];
        $items = TableRegistry::get('Events.Events')->find()
            ->andWhere(SearchProviders::conditions($words, ['Events.title', 'Events.location', 'Events.description']))
            ->order(['Events.starts_at' => 'DESC', 'Events.id' => 'DESC'])
            ->limit($limit)->toArray();
        foreach ($items as $item) {
            $results[] = ['title' => (string)$item->title, 'url' => '/agenda/' . $item->id, 'excerpt' => SearchProviders::excerpt($item->description), 'date' => $item->starts_at];
        }

        return $results;
    });

/**
 * «Na junta» on the dashboard: the events of the agenda on a day (one of
 * several days that began before it, without the time).
 */
    DayAgenda::register('events', 'events', function (string $date): array {
        $zone = OpeningHours::zone();
        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($date . ' 00:00:00', $zone);
        $events = TableRegistry::get('Events.Events')->find('inPeriod', [
            'from' => $start->setTimezone($utc)->format('Y-m-d H:i:s'),
            'until' => $start->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
        ])->toArray();
        $entries = [];
        foreach ($events as $event) {
            $begins = Content::toDisplayTimezone($event->starts_at);
            $entries[] = [
                'time' => $begins !== null && $begins->format('Y-m-d') === $date ? $begins->format('H:i') : null,
                'title' => 'Evento · ' . $event->title,
                'url' => '/gestao/agenda/' . $event->id . '/editar',
                'note' => trim((string)$event->location) !== '' ? (string)$event->location : null,
            ];
        }

        return $entries;
    });
