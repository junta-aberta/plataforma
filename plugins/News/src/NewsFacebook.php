<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace News;

use App\Core\Social\FacebookPage;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\Log\Log;
use Nata\ORM\TableRegistry;
use News\Model\Entity\NewsItem;
use News\Model\Table\NewsItems;
use Throwable;

/**
 * News posted on the freguesia's Facebook page (App\Core\Social\FacebookPage),
 * from the server: a news item marked "Publicar também no Facebook"
 * (facebook_share) is posted once, when it is out and public: at the save that
 * publishes it, or, when scheduled, by the job news.facebook (scheduled_run,
 * every 5 minutes). The post has the summary (or the title) and the address;
 * Facebook draws the card from the Open Graph tags of the page.
 *
 * The result stays on the news item: facebook_post_id and facebook_posted_at,
 * or facebook_error, shown in the editor with "Tentar de novo". A failure
 * never stops the save of the news item, and is never retried by itself.
 */
class NewsFacebook {

/**
 * Whether the news item is waiting to be posted: marked, public and out, not
 * posted, without an error.
 *
 * @param \News\Model\Entity\NewsItem $item News item.
 * @return bool
 */
    public static function isDue(NewsItem $item): bool {
        return (bool)$item->get('facebook_share')
            && $item->state() === NewsItems::STATUS_PUBLISHED
            && $item->isOut()
            && (string)$item->get('facebook_post_id') === ''
            && (string)$item->get('facebook_error') === '';
    }

/**
 * Posts the news item on the page and keeps the result on it.
 *
 * @param \News\Model\Entity\NewsItem $item News item (saved).
 * @return bool Whether it was posted.
 */
    public static function publish(NewsItem $item): bool {
        $link = 'https://' . TenantContext::current()->domain . '/noticias/' . $item->get('slug');
        try {
            $postId = FacebookPage::publish(self::message($item), $link);
            $item->set(['facebook_post_id' => $postId, 'facebook_posted_at' => gmdate('Y-m-d H:i:s'), 'facebook_error' => null]);
        } catch (Throwable $throwable) {
            Log::write('warning', sprintf('Facebook: news item %d not posted: %s', (int)$item->get('id'), $throwable->getMessage()));
            $item->set('facebook_error', mb_substr($throwable->getMessage(), 0, 500) ?: 'O Facebook recusou a publicação.');
        }
        TableRegistry::get('News.NewsItems')->save($item);

        return (string)$item->get('facebook_post_id') !== '';
    }

/**
 * The text of the post: the summary, or the title.
 *
 * @param \News\Model\Entity\NewsItem $item News item.
 * @return string
 */
    public static function message(NewsItem $item): string {
        $summary = trim((string)$item->get('summary'));

        return $summary !== '' ? $summary : trim((string)$item->get('title'));
    }

/**
 * The job news.facebook: posts the news items marked whose time came (the
 * scheduled ones), published in the last News.facebookCatchUpHours (an older
 * one, e.g. while the page was disconnected, waits for "Publicar agora no
 * Facebook" in the editor). Nothing without a usable page.
 *
 * @return string|null Summary for the log (null: nothing done).
 */
    public static function publishDue(): ?string {
        if (!FacebookPage::usable()) {
            return null;
        }
        $since = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->modify('-' . max(1, (int)Configure::read('News.facebookCatchUpHours')) . ' hours')
            ->format('Y-m-d H:i:s');
        $items = TableRegistry::get('News.NewsItems')->find('published')
            ->andWhere([
                'NewsItems.facebook_share' => 1,
                'NewsItems.facebook_post_id IS' => null,
                'NewsItems.facebook_error IS' => null,
                'NewsItems.published_at >=' => $since,
            ])
            ->limit(10)
            ->toArray();
        if ($items === []) {
            return null;
        }
        $posted = 0;
        foreach ($items as $item) {
            if (FacebookPage::usable() && self::publish($item)) {
                $posted++;
            }
        }

        return sprintf('%d de %d publicadas no Facebook', $posted, count($items));
    }

}
