<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Orgaos\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Terms of office: table office_terms (domain table, scoped by tenant). The
 * current term is the latest one that has started.
 */
class OfficeTerms extends TenantScopedTable {

/**
 * All the terms, newest first.
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    public function newestFirst(): array {
        return $this->find()->order(['OfficeTerms.starts_on' => 'DESC', 'OfficeTerms.id' => 'DESC'])->toArray();
    }

/**
 * The current term (the latest one already started), or null.
 *
 * @param string|null $today Date Y-m-d (tests), or today.
 * @return \Nata\ORM\Entity|null
 */
    public function current(?string $today = null): ?Entity {
        return $this->find()
            ->where(['OfficeTerms.starts_on <=' => $today ?? gmdate('Y-m-d')])
            ->order(['OfficeTerms.starts_on' => 'DESC', 'OfficeTerms.id' => 'DESC'])
            ->first() ?: null;
    }

}
