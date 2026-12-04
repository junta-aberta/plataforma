<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Duty shifts of the pharmacies: table pharmacy_shifts (domain table, scoped
 * by tenant). The days are local dates, both included.
 */
class PharmacyShifts extends TenantScopedTable {

/**
 * Shifts that end on or after a day, from the earliest.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `from` (Y-m-d).
 * @return \Nata\ORM\Query
 */
    public function findFrom(Query $query, array $options): Query {
        return $query
            ->where(['PharmacyShifts.ends_on >=' => (string)$options['from']])
            ->order(['PharmacyShifts.starts_on' => 'ASC', 'PharmacyShifts.id' => 'ASC']);
    }

/**
 * Shifts on a day.
 *
 * @param string $day Day (Y-m-d).
 * @return array<int, \Nata\ORM\Entity>
 */
    public function onDay(string $day): array {
        return $this->find('from', ['from' => $day])->andWhere(['PharmacyShifts.starts_on <=' => $day])->toArray();
    }

}
