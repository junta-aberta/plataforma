<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Service;

use Activity\Model\Entity\ActivityEntry;
use App\Core\Calendar\BusinessDays;
use App\Core\Social\FacebookPage;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\Log\Log;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Work of the junta posted on the freguesia's Facebook page
 * (App\Core\Social\FacebookPage), from the server, as the news are: an entry
 * marked "Publicar também no Facebook" (facebook_share) is posted once, when
 * it is on the site (published, of a day that came): at the save or, for an
 * entry of a later day, by the job activity.facebook (scheduled_run). The post
 * has the title and the start of the text, and the address; Facebook draws the
 * card (with the photo) from the Open Graph tags of the page.
 *
 * The result stays on the entry (facebook_post_id and facebook_posted_at, or
 * facebook_error, shown in the editor with "Tentar de novo"). A failure never
 * stops the save, and is never retried by itself.
 */
class ActivityFacebook {

/**
 * Whether the entry is on the site: published, of a day that came.
 *
 * @param \Nata\ORM\Entity $entry Entry.
 * @return bool
 */
    public static function isOnSite(Entity $entry): bool {
        $doneOn = $entry->get('done_on');
        $doneOn = $doneOn instanceof DateTimeInterface ? $doneOn->format('Y-m-d') : substr((string)$doneOn, 0, 10);

        return (bool)$entry->get('published') && $doneOn !== '' && $doneOn <= BusinessDays::today();
    }

/**
 * Whether the entry is waiting to be posted: marked, on the site, not posted,
 * without an error.
 *
 * @param \Nata\ORM\Entity $entry Entry.
 * @return bool
 */
    public static function isDue(Entity $entry): bool {
        return (bool)$entry->get('facebook_share')
            && self::isOnSite($entry)
            && (string)$entry->get('facebook_post_id') === ''
            && (string)$entry->get('facebook_error') === '';
    }

/**
 * Posts the entry on the page and keeps the result on it.
 *
 * @param \Nata\ORM\Entity $entry Entry (saved).
 * @return bool Whether it was posted.
 */
    public static function publish(Entity $entry): bool {
        $link = 'https://' . TenantContext::current()->domain . '/atividade/' . (int)$entry->get('id');
        $values = [];
        try {
            $values = ['facebook_post_id' => FacebookPage::publish(self::message($entry), $link), 'facebook_posted_at' => gmdate('Y-m-d H:i:s'), 'facebook_error' => null];
        } catch (Throwable $throwable) {
            Log::write('warning', sprintf('Facebook: activity entry %d not posted: %s', (int)$entry->get('id'), $throwable->getMessage()));
            $values = ['facebook_error' => mb_substr($throwable->getMessage(), 0, 500) ?: 'O Facebook recusou a publicação.'];
        }
        TableRegistry::get('Activity.ActivityEntries')->updateAll($values, ['id' => (int)$entry->get('id')]);
        $entry->set($values);

        return (string)$entry->get('facebook_post_id') !== '';
    }

/**
 * The text of the post: the title and the start of the text.
 *
 * @param \Nata\ORM\Entity $entry Entry.
 * @return string
 */
    public static function message(Entity $entry): string {
        $title = trim((string)$entry->get('title'));
        $excerpt = $entry instanceof ActivityEntry ? trim($entry->excerpt()) : '';

        return $excerpt === '' ? $title : $title . "\n\n" . $excerpt;
    }

/**
 * The job activity.facebook: posts the entries marked whose day came,
 * of the last Activity.facebookCatchUpDays (an older one waits for "Publicar
 * agora no Facebook" in the editor). Nothing without a usable page.
 *
 * @return string|null Summary for the log (null: nothing done).
 */
    public static function publishDue(): ?string {
        if (!FacebookPage::usable()) {
            return null;
        }
        $since = (new DateTimeImmutable(BusinessDays::today(), new DateTimeZone('UTC')))
            ->modify('-' . max(1, (int)Configure::read('Activity.facebookCatchUpDays')) . ' days')
            ->format('Y-m-d');
        $entries = TableRegistry::get('Activity.ActivityEntries')->find('published')
            ->andWhere([
                'ActivityEntries.facebook_share' => 1,
                'ActivityEntries.facebook_post_id IS' => null,
                'ActivityEntries.facebook_error IS' => null,
                'ActivityEntries.done_on >=' => $since,
            ])
            ->limit(10)
            ->toArray();
        if ($entries === []) {
            return null;
        }
        $posted = 0;
        foreach ($entries as $entry) {
            if (FacebookPage::usable() && self::publish($entry)) {
                $posted++;
            }
        }

        return sprintf('%d de %d trabalhos publicados no Facebook', $posted, count($entries));
    }

}
