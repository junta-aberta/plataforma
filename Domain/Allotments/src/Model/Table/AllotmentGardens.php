<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Community gardens: table allotment_gardens (domain table, scoped by tenant).
 */
class AllotmentGardens extends TenantScopedTable {

/**
 * The gardens shown on the site, by name.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['AllotmentGardens.published' => 1])
            ->order(['AllotmentGardens.name' => 'ASC']);
    }

/**
 * Names of the gardens: id => name.
 *
 * @param bool $acceptingOnly Only the published ones that accept applications.
 * @return array<int, string>
 */
    public function names(bool $acceptingOnly = false): array {
        $query = $acceptingOnly
            ? $this->find('published')->andWhere(['AllotmentGardens.applications_open' => 1])
            : $this->find()->order(['AllotmentGardens.name' => 'ASC']);
        $names = [];
        foreach ($query->toArray() as $garden) {
            $names[(int)$garden->id] = (string)$garden->name;
        }

        return $names;
    }

}
