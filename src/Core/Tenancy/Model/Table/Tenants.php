<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Model\Table;

use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Table;

/**
 * Freguesias (tenants) of the installation.
 *
 * It is the only table read without scoping: it is the one the request's tenant
 * is resolved from. It does not extend TenantScopedTable.
 */
class Tenants extends Table {

/**
 * A new record is always inserted: save() never takes a row with the same
 * UNIQUE value as the existing one (NataPHP 1.1.10; ignored by 1.1.9, where the
 * code checks the duplicates itself before saving).
 *
 * @var bool
 */
    protected $_matchUnique = false;

/**
 * Active tenant with its own domain $domain.
 *
 * @param string $domain Normalized host (lowercase, without port).
 * @return \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    public function activeByDomain(string $domain): ?Tenant {
        return $this->find()->where(['Tenants.domain' => $domain, 'Tenants.active' => 1])->first() ?: null;
    }

/**
 * Active tenant with the slug $slug (subdomain <slug>.<base domain>).
 *
 * @param string $slug Slug.
 * @return \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    public function activeBySlug(string $slug): ?Tenant {
        return $this->find()->where(['Tenants.slug' => $slug, 'Tenants.active' => 1])->first() ?: null;
    }

/**
 * All active tenants (for jobs that run in each freguesia).
 *
 * @return array<int, \App\Core\Tenancy\Model\Entity\Tenant>
 */
    public function allActive(): array {
        return $this->find()->where(['Tenants.active' => 1])->order(['Tenants.id' => 'ASC'])->toArray();
    }

}
