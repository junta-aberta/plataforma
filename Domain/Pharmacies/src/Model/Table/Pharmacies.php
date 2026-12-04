<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Pharmacies\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Pharmacies of the area: table pharmacies (domain table, scoped by tenant).
 */
class Pharmacies extends TenantScopedTable {

/**
 * Every pharmacy by id, in the order of the names.
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public function byId(): array {
        $pharmacies = [];
        foreach ($this->find()->order(['Pharmacies.name' => 'ASC'])->toArray() as $pharmacy) {
            $pharmacies[(int)$pharmacy->id] = $pharmacy;
        }

        return $pharmacies;
    }

}
