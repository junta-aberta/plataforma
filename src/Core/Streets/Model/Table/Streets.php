<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Streets of the freguesia: table streets (domain table, scoped by tenant).
 */
class Streets extends TenantScopedTable {

/**
 * Format of a postal code.
 *
 * @var string
 */
    public const POSTAL_CODE = '/^\d{4}-\d{3}$/';

/**
 * Every street, by name.
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public function alphabetical(): array {
        return $this->find()->order(['Streets.name' => 'ASC', 'Streets.postal_code' => 'ASC'])->toArray();
    }

}
