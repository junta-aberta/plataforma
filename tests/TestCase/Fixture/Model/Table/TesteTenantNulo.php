<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Tabela com tenant_id que aceita NULL (schema inválido).
 */
class TesteTenantNulo extends TenantScopedTable {}
