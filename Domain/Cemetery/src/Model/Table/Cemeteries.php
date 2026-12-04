<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Cemeteries managed by the junta: table cemeteries (domain table, scoped by
 * tenant).
 */
class Cemeteries extends TenantScopedTable {

/**
 * Published cemeteries, by name.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Cemeteries.published' => 1])
            ->order(['Cemeteries.name' => 'ASC']);
    }

/**
 * Every cemetery of the tenant: id => name.
 *
 * @return array<int, string>
 */
    public function names(): array {
        $names = [];
        foreach ($this->find()->order(['Cemeteries.name' => 'ASC'])->toArray() as $cemetery) {
            $names[(int)$cemetery->id] = (string)$cemetery->name;
        }

        return $names;
    }

}
