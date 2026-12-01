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
 * Freguesias (tenants) da instalação.
 *
 * É a única tabela lida sem scoping: é por ela que o tenant do pedido é resolvido.
 * Não estende TenantScopedTable.
 */
class Tenants extends Table {

/**
 * Tenant ativo com o domínio próprio $dominio.
 *
 * @param string $dominio Host normalizado (minúsculas, sem porta).
 * @return \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    public function ativoPorDominio(string $dominio): ?Tenant {
        return $this->find()->where(['Tenants.dominio' => $dominio, 'Tenants.ativo' => 1])->first() ?: null;
    }

/**
 * Tenant ativo com o slug $slug (subdomínio <slug>.<domínio base>).
 *
 * @param string $slug Slug.
 * @return \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    public function ativoPorSlug(string $slug): ?Tenant {
        return $this->find()->where(['Tenants.slug' => $slug, 'Tenants.ativo' => 1])->first() ?: null;
    }

/**
 * Todos os tenants ativos (para trabalhos que correm em cada freguesia).
 *
 * @return array<int, \App\Core\Tenancy\Model\Entity\Tenant>
 */
    public function ativos(): array {
        return $this->find()->where(['Tenants.ativo' => 1])->order(['Tenants.id' => 'ASC'])->toArray();
    }

}
