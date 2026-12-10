<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Meetings of the executivo and sessions of the assembleia: table meetings
 * (domain table, scoped by tenant). Public only when published; a cancelled
 * one stays on the site, marked. "Upcoming" counts from the start of today
 * (local): a meeting of today is still upcoming after it started.
 */
class Meetings extends TenantScopedTable {

/**
 * The orgaos that meet: stored value => name (pt-PT).
 *
 * @var array<string, string>
 */
    public const ORGAOS = [
        'executivo' => 'Junta de Freguesia',
        'assembleia' => 'Assembleia de Freguesia',
    ];

/**
 * Kinds of meeting: stored value => label (pt-PT, feminine: «reunião»,
 * «sessão»).
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'ordinary' => 'Ordinária',
        'extraordinary' => 'Extraordinária',
    ];

/**
 * Published meetings.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query->where(['Meetings.published' => 1]);
    }

/**
 * Published meetings from the start of today on, soonest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findUpcoming(Query $query, array $options): Query {
        return $query
            ->where(['Meetings.published' => 1, 'Meetings.starts_at >=' => self::startOfToday($options['now'] ?? null)])
            ->order(['Meetings.starts_at' => 'ASC', 'Meetings.id' => 'ASC']);
    }

/**
 * Published meetings before today, latest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findPast(Query $query, array $options): Query {
        return $query
            ->where(['Meetings.published' => 1, 'Meetings.starts_at <' => self::startOfToday($options['now'] ?? null)])
            ->order(['Meetings.starts_at' => 'DESC', 'Meetings.id' => 'DESC']);
    }

/**
 * The next public meeting that is not cancelled (the home page), or null.
 *
 * @param \DateTimeInterface|null $now Now (tests).
 * @return \Nata\ORM\Entity|null
 */
    public function nextPublic(?DateTimeInterface $now = null): ?Entity {
        return $this->find('upcoming', ['now' => $now])
            ->andWhere(['Meetings.public' => 1, 'Meetings.cancelled' => 0])
            ->first() ?: null;
    }

/**
 * The start of today in the display timezone, as UTC (Y-m-d H:i:s).
 *
 * @param \DateTimeInterface|null $now Now (tests).
 * @return string
 */
    public static function startOfToday(?DateTimeInterface $now = null): string {
        $zone = new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon'));
        $local = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->setTimezone($zone)->setTime(0, 0);

        return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

}
