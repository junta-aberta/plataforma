<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Query;

/**
 * News: table news_items (domain table, scoped by tenant).
 *
 * A news item is public from its published_at (UTC) on; without it, it is a draft.
 */
class NewsItems extends TenantScopedTable {

/**
 * Published news, newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        $now = $options['now'] ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return $query
            ->where([
                'NewsItems.published_at IS NOT' => null,
                'NewsItems.published_at <=' => $now->format('Y-m-d H:i:s'),
            ])
            ->order(['NewsItems.published_at' => 'DESC', 'NewsItems.id' => 'DESC']);
    }

}
