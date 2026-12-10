<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace News\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use News\Model\Entity\NewsItem;
use Nata\ORM\Query;

/**
 * News: table news_items (domain table, scoped by tenant).
 *
 * The workflow of a CMS's posts: a news item is a draft, waiting for review
 * (pending), published (scheduled while published_at is in the future) or
 * private (published, but only by its link: out of the lists, the home page
 * and the search). In the trash (trashed_at) it is out of everything and keeps
 * its status, for the restore; the trash is emptied after News.trashDays.
 * Its photos are the association 'Photos' (App\Core\Files\Photos).
 */
class NewsItems extends TenantScopedTable {

/**
 * Draft.
 *
 * @var string
 */
    public const STATUS_DRAFT = 'draft';

/**
 * Waiting for review (written by staff; published by the executivo or the
 * administrator of the junta).
 *
 * @var string
 */
    public const STATUS_PENDING = 'pending';

/**
 * Published (or scheduled, with a future date).
 *
 * @var string
 */
    public const STATUS_PUBLISHED = 'published';

/**
 * Published, only by its link.
 *
 * @var string
 */
    public const STATUS_PRIVATE = 'private';

/**
 * Stored statuses.
 *
 * @var array<int, string>
 */
    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_PUBLISHED, self::STATUS_PRIVATE];

/**
 * The photos of a news item (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published news (public, in the lists), newest first, with their photos.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(self::visibleConditions([self::STATUS_PUBLISHED], $options['now'] ?? null))
            ->contain([Photos::ASSOCIATION])
            ->order(['NewsItems.published_at' => 'DESC', 'NewsItems.id' => 'DESC']);
    }

/**
 * News that can be opened by their address: the published ones and the
 * private ones.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findViewable(Query $query, array $options): Query {
        return $query->where(self::visibleConditions([self::STATUS_PUBLISHED, self::STATUS_PRIVATE], $options['now'] ?? null));
    }

/**
 * Conditions of the news with one of $statuses that are out now (published_at
 * in the past) and not in the trash.
 *
 * @param array<int, string> $statuses Statuses.
 * @param \DateTimeInterface|null $now Now (UTC; tests).
 * @return array
 */
    public static function visibleConditions(array $statuses, ?DateTimeInterface $now = null): array {
        $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return [
            'NewsItems.status IN' => $statuses,
            'NewsItems.trashed_at IS' => null,
            'NewsItems.published_at IS NOT' => null,
            'NewsItems.published_at <=' => $now->format('Y-m-d H:i:s'),
        ];
    }

/**
 * The news item marked to be shown large on the home page, if it is
 * published.
 *
 * @return \News\Model\Entity\NewsItem|null
 */
    public function featured(): ?NewsItem {
        return $this->find('published')->andWhere(['NewsItems.featured' => 1])->first();
    }

/**
 * Only one news item is shown large on the home page: marking $id unmarks the
 * others.
 *
 * @param int $id News item marked.
 * @return void
 */
    public function unfeatureOthers(int $id): void {
        $this->updateAll(['featured' => 0], ['featured' => 1, 'id !=' => $id]);
    }

/**
 * Empties the trash of the current tenant: deletes the news in it for more
 * than $days days, with their photos.
 *
 * @param int $days Days in the trash.
 * @return int News deleted.
 */
    public function purgeTrash(int $days): int {
        $limit = gmdate('Y-m-d H:i:s', time() - max(0, $days) * 86400);
        $deleted = 0;
        foreach ($this->find()->where(['NewsItems.trashed_at IS NOT' => null, 'NewsItems.trashed_at <' => $limit])->toArray() as $item) {
            Photos::deleteAll($item);
            $this->delete($item);
            $deleted++;
        }

        return $deleted;
    }

}
