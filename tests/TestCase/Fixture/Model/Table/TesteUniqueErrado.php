<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Tabela com um UNIQUE que não começa por tenant_id (schema inválido).
 */
class TesteUniqueErrado extends TenantScopedTable {}
