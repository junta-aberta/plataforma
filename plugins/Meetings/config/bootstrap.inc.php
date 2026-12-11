<?php
/**
 * Meetings module: bootstrap.
 *
 * The limits of the documents, their access policy, the entries in the public
 * and management menus, the next public session on the home page, the
 * meetings in "Próximos dias na freguesia", the search, the reminder of the
 * minutes not yet on the site and the ownership of the minutes (each one
 * belongs to its meeting, App\Core\Content\Minutes).
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Auth\Roles;
use App\Core\Content\Minutes;
use App\Core\Files\FilePolicy;
use App\Core\Home\HomeSections;
use App\Core\Home\UpcomingDays;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Notify\Notifications;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Scheduler\ScheduledJobs;
use App\Core\Search\SearchProviders;
use App\View\Helper\Content;
use Meetings\Model\Table\MeetingFiles;
use Meetings\Service\MeetingNotices;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'meetings', 25, 'Reuniões e sessões', '/reunioes');

    // «Encontre também» on the home page.
    HomeLinks::register('meetings', 'meetings', 20, HomeLinks::page('Reuniões e sessões', 'As reuniões do executivo e as sessões da assembleia, com as ordens do dia e as atas.', '/reunioes'));
    Configure::write('Features.adminUrls.meetings', '/gestao/reunioes');
    Configure::write('Features.adminGroups.meetings', 'freguesia');
    Configure::write('Features.adminShortcuts.meetings', ['label' => 'Nova reunião ou sessão', 'url' => '/gestao/reunioes/nova']);

    Configure::write('Meetings', [
        'maxFileBytes' => 20 * 1024 * 1024,
        'maxOtherFiles' => 10,
        // The management area reminds the meetings that happened more than
        // this many days ago (and less than a year) without minutes on the
        // site: the minutes are usually approved at the next meeting.
        'minutesNoticeDays' => 45,
        // Email notices (MeetingNotices): sent only between these local
        // hours; a meeting less than reminderSkipHours away when announced
        // gets no reminder; minutes of meetings older than
        // minutesNoticeMaxDays (old minutes put on the site) are not sent.
        'noticeHours' => [8, 21],
        'reminderSkipHours' => 36,
        'minutesNoticeMaxDays' => 120,
        'unconfirmedDays' => 7,
        'limitPerIp' => ['count' => 10, 'seconds' => 3600],
    ]);

/**
 * Email notices to the subscriptions (App\Core\Notify): the notifications,
 * the job that sends the ones due, the subscriptions never confirmed and the
 * privacy policy.
 */
    foreach (MeetingNotices::NOTIFICATIONS as $meetingNotification) {
        Notifications::register($meetingNotification);
    }
    unset($meetingNotification);
    ScheduledJobs::register('meetings.notices', 'meetings', function (): ?string {
        $sent = (new MeetingNotices())->run();

        return $sent === 0 ? null : sprintf('%d avisos de reuniões enviados', $sent);
    });
    RetentionJobs::register('meetings.unconfirmed', function (): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Meetings.unconfirmedDays')), new DateTimeZone('UTC'));

        return (new MeetingNotices())->purgeUnconfirmed($before);
    });
    PrivacyNotices::register('meetings', 'meetings', 66, fn (): array => [
        'title' => 'Avisos das reuniões por email',
        'data' => 'O endereço de email inscrito e os órgãos escolhidos.',
        'purpose' => 'Enviar os avisos das reuniões da junta e das sessões da assembleia: quando são marcadas, na véspera, se forem canceladas e quando a ata é publicada.',
        'basis' => 'Consentimento (artigo 6.º, n.º 1, alínea a), do RGPD), que se retira com o link de cada email.',
        'retention' => sprintf('Uma inscrição não confirmada é apagada ao fim de %d dias; uma confirmada, quando é cancelada. O registo de cada envio (sem o endereço) é apagado ao fim de %d dias.', (int)Configure::read('Meetings.unconfirmedDays'), (int)Configure::read('Notify.keepDays')),
    ]);

/**
 * The documents of a meeting are public while it is published; the
 * management roles also see the others.
 */
    FilePolicy::register(MeetingFiles::FILE_CATEGORY, function ($file, $request): bool {
        $row = TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.file_id' => (int)$file->id])->first();
        if ($row !== null && TableRegistry::get('Meetings.Meetings')->find('published')->andWhere(['Meetings.id' => (int)$row->meeting_id])->count() > 0) {
            return true;
        }
        $userId = FilePolicy::userId($request);

        return $userId !== null && array_intersect(Roles::MANAGEMENT, Roles::forUser($userId)) !== [];
    });

/**
 * Home page: the next public session or meeting, beside «O que vem aí» (which
 * leaves it out: `url`).
 */
    HomeSections::register('meetings.next', 'meetings', HomeSections::SLOT_MEETING, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'next.tpl', function () {
        $meeting = TableRegistry::get('Meetings.Meetings')->nextPublic();

        if ($meeting === null) {
            return null;
        }
        $items = $meeting->agendaItems();

        return ['meeting' => $meeting, 'url' => '/reunioes/' . $meeting->id, 'agenda' => array_slice($items, 0, 3), 'more' => max(0, count($items) - 3)];
    });

    UpcomingDays::register('meetings', 'meetings', function (int $limit): array {
        $items = [];
        foreach (TableRegistry::get('Meetings.Meetings')->find('upcoming')->andWhere(['Meetings.public' => 1, 'Meetings.cancelled' => 0])->limit($limit)->toArray() as $meeting) {
            $items[] = ['starts_at' => $meeting->starts_at, 'ends_at' => null, 'title' => $meeting->title(), 'url' => '/reunioes/' . $meeting->id, 'place' => $meeting->place, 'kind' => 'event'];
        }

        return $items;
    });

/**
 * Search: one result per published meeting, never two. A meeting with minutes
 * is found as its minutes («Ata da reunião … de 12 de março de 2026»); one
 * without, as the meeting. The words are looked for in its name, orgao, date
 * written out, place, agenda and notes and, for minutes that came from the
 * documents, in their title there. The dates and names are generated, so the
 * matching is in PHP (SearchProviders::matchesAll(), as the database would);
 * a freguesia has a few dozen meetings a year.
 */
    SearchProviders::register('reunioes', 'Reuniões e sessões', 'meetings', function (array $words, int $limit): array {
        $meetings = TableRegistry::get('Meetings.Meetings')->find('published')
            ->order(['Meetings.starts_at' => 'DESC', 'Meetings.id' => 'DESC'])
            ->toArray();
        $documents = TableRegistry::get('Meetings.MeetingFiles')->ofMeetings(array_map(fn ($meeting) => (int)$meeting->id, $meetings));
        $results = [];
        foreach ($meetings as $meeting) {
            $minutes = $documents[(int)$meeting->id]['minutes'][0] ?? null;
            $terms = [
                $meeting->title(),
                $meeting->orgaoLabel(),
                Content::format($meeting->starts_at, 'weekdayYear'),
                (string)Content::toDisplayTimezone($meeting->starts_at)?->format('d/m/Y j/n/Y d-m-Y Y-m-d'),
                (string)$meeting->place,
                (string)$meeting->agenda,
                (string)$meeting->notes,
            ];
            if ($minutes !== null) {
                $terms[] = $meeting->minutesTitle();
                $terms[] = (string)$minutes['row']->search_title;
            }
            if (!SearchProviders::matchesAll($words, implode("\n", $terms))) {
                continue;
            }
            $results[] = [
                'title' => $minutes === null ? $meeting->title() : $meeting->minutesTitle(),
                'url' => '/reunioes/' . $meeting->id,
                'excerpt' => SearchProviders::excerpt(implode(' · ', $meeting->agendaItems())),
                'date' => $meeting->starts_at,
            ];
            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    });

/**
 * The meetings that happened a while ago without minutes on the site.
 */
    Attention::register('meetings.minutes', 'meetings', 40, function (): ?array {
        $days = (int)Configure::read('Meetings.minutesNoticeDays');
        $meetings = TableRegistry::get('Meetings.Meetings')->find('published')
            ->andWhere([
                'Meetings.cancelled' => 0,
                'Meetings.starts_at <' => gmdate('Y-m-d H:i:s', strtotime(sprintf('-%d days', $days))),
                'Meetings.starts_at >=' => gmdate('Y-m-d H:i:s', strtotime('-1 year')),
            ])
            ->order(['Meetings.starts_at' => 'ASC'])
            ->toArray();
        if ($meetings === []) {
            return null;
        }
        $documents = TableRegistry::get('Meetings.MeetingFiles')->ofMeetings(array_map(fn ($meeting) => (int)$meeting->id, $meetings));
        $missing = array_values(array_filter($meetings, fn ($meeting) => empty($documents[(int)$meeting->id]['minutes'])));
        if ($missing === []) {
            return null;
        }
        $first = $missing[0];

        return [
            'title' => count($missing) === 1 ? '1 reunião sem ata no site' : sprintf('%d reuniões sem ata no site', count($missing)),
            'icon' => 'document',
            'text' => sprintf('A mais antiga é a %s de %s.', $first->titleInSentence(), Content::format($first->starts_at, 'date')),
            'url' => '/gestao/reunioes/' . $first->id . '/editar',
            'link' => 'Acrescentar a ata',
        ];
    });

/**
 * The minutes belong to their meetings: listed for the category "Atas" of the
 * documents, never copied there.
 */
    Minutes::registerOwner('meetings', '/reunioes', MeetingFiles::FILE_CATEGORY, function (?int $year): array {
        $meetings = TableRegistry::get('Meetings.Meetings')->find('published')
            ->order(['Meetings.starts_at' => 'DESC', 'Meetings.id' => 'DESC'])
            ->toArray();
        $documents = TableRegistry::get('Meetings.MeetingFiles')->ofMeetings(array_map(fn ($meeting) => (int)$meeting->id, $meetings));
        $minutes = [];
        foreach ($meetings as $meeting) {
            $file = $documents[(int)$meeting->id]['minutes'][0]['file'] ?? null;
            if ($file === null || ($year !== null && (int)Content::toDisplayTimezone($meeting->starts_at)?->format('Y') !== $year)) {
                continue;
            }
            $minutes[] = [
                'title' => $meeting->minutesTitle(),
                'date' => $meeting->starts_at,
                'file_uuid' => (string)$file->uuid,
                'file_name' => (string)$file->name,
                'file_size' => (int)$file->size,
                'page_url' => '/reunioes/' . $meeting->id,
            ];
        }

        return $minutes;
    });

/**
 * Minutes still in the documents, waiting to be attached to their meeting.
 */
    Attention::register('meetings.unattached', 'meetings', 41, function (): ?array {
        $minutes = Minutes::unattached();
        if ($minutes === []) {
            return null;
        }

        return [
            'title' => count($minutes) === 1 ? '1 ata em Documentos por associar a uma reunião' : sprintf('%d atas em Documentos por associar a uma reunião', count($minutes)),
            'icon' => 'document',
            'text' => 'Em cada reunião, escolha a sua ata em «Ata que já está em Documentos». A ata passa para a reunião, sem cópias.',
            'url' => '/gestao/reunioes',
            'link' => 'Ver as reuniões',
        ];
    });
