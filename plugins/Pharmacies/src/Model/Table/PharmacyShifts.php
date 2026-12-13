<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\ORM\Query;

/**
 * Duty shifts of the pharmacies: table pharmacy_shifts (domain table, scoped
 * by tenant). A shift is the window [starts_at, ends_at), in UTC.
 */
class PharmacyShifts extends TenantScopedTable {

/**
 * Shifts that have not ended at a moment (the one going on and the next
 * ones), from the earliest.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `now` (DateTimeImmutable).
 * @return \Nata\ORM\Query
 */
    public function findAhead(Query $query, array $options): Query {
        return $query
            ->where(['PharmacyShifts.ends_at >' => self::utc($options['now'])])
            ->order(['PharmacyShifts.starts_at' => 'ASC', 'PharmacyShifts.id' => 'ASC']);
    }

/**
 * Shifts going on at a moment: started at or before it, ending after it.
 *
 * @param \DateTimeImmutable $now Moment.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function at(DateTimeImmutable $now): array {
        return $this->find('ahead', ['now' => $now])->andWhere(['PharmacyShifts.starts_at <=' => self::utc($now)])->toArray();
    }

/**
 * The end of the last shift, or null without shifts.
 *
 * @return \DateTimeImmutable|null
 */
    public function lastEnd(): ?DateTimeImmutable {
        $last = $this->find()->order(['PharmacyShifts.ends_at' => 'DESC'])->first();

        return $last === null ? null : self::moment($last->ends_at);
    }

/**
 * A moment as the columns store it (UTC).
 *
 * @param \DateTimeImmutable $moment Moment.
 * @return string
 */
    public static function utc(DateTimeImmutable $moment): string {
        return $moment->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

/**
 * A stored moment (UTC) as a DateTimeImmutable in UTC.
 *
 * @param mixed $value Stored value.
 * @return \DateTimeImmutable
 */
    public static function moment(mixed $value): DateTimeImmutable {
        if ($value instanceof DateTimeInterface) {
            return new DateTimeImmutable($value->format('Y-m-d H:i:s'), new DateTimeZone('UTC'));
        }

        return new DateTimeImmutable((string)$value, new DateTimeZone('UTC'));
    }

}
