<?php
/**
 * Activity module: bootstrap.
 *
 * The entries in the public and management menus, the latest work on the home
 * page and the search.
 *
 * @license EUPL-1.2
 */

use Activity\Service\ActivityFacebook;
use App\Core\Content\RecentContent;
use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use App\Core\Scheduler\ScheduledJobs;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Activity', [
        // An entry marked «Publicar também no Facebook» of a later day is posted
        // by the job activity.facebook when its day comes; one of more than
        // these days ago waits for «Publicar agora no Facebook» in the editor.
        'facebookCatchUpDays' => 3,
    ]);

    PublicMenu::add('news', 'activity', 30, 'Atividade da junta', '/atividade');
    Configure::write('Features.adminUrls.activity', '/gestao/atividade');
    Configure::write('Features.adminGroups.activity', 'content');
    Configure::write('Features.adminShortcuts.activity', ['label' => 'Registar trabalho feito', 'url' => '/gestao/atividade/novo', 'group' => 'records']);

/**
 * Home page: the latest three pieces of work, beside the documents.
 */
    HomeSections::register('activity', 'activity', HomeSections::SLOT_ACTIVITY, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $entries = TableRegistry::get('Activity.ActivityEntries')->find('published')->limit(3)->toArray();

        return $entries === [] ? null : ['entries' => $entries];
    });

/**
 * The entries marked «Publicar também no Facebook» whose day came.
 */
    ScheduledJobs::register('activity.facebook', 'activity', fn (): ?string => ActivityFacebook::publishDue());

/**
 * Search: the published work, by its title, place and text.
 */
    SearchProviders::register('atividade', 'Atividade da junta', 'activity', function (array $words, int $limit): array {
        $results = [];
        $entries = TableRegistry::get('Activity.ActivityEntries')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['ActivityEntries.title', 'ActivityEntries.place', 'ActivityEntries.body']))
            ->limit($limit)->toArray();
        foreach ($entries as $entry) {
            $results[] = ['title' => $entry->title, 'url' => '/atividade/' . $entry->id, 'excerpt' => SearchProviders::excerpt($entry->excerpt()), 'date' => $entry->done_on];
        }

        return $results;
    });

/**
 * The weekly newsletter («O que aconteceu»): the work of the junta published
 * since its last edition (by the day it was done).
 */
    RecentContent::register('activity', 'activity', 20, 'Atividade da junta', function (DateTimeImmutable $since, int $limit): array {
        $items = [];
        $entries = TableRegistry::get('Activity.ActivityEntries')->find('published')
            ->andWhere(['ActivityEntries.done_on >' => $since->setTimezone(new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon')))->format('Y-m-d')])
            ->limit($limit)->toArray();
        foreach ($entries as $entry) {
            $items[] = ['title' => (string)$entry->title, 'url' => '/atividade/' . $entry->id, 'date' => $entry->done_on, 'summary' => mb_strimwidth($entry->excerpt(), 0, 200, '…')];
        }

        return $items;
    });
