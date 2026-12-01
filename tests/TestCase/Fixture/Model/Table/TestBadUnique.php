<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Table with a UNIQUE key that does not start with tenant_id (invalid schema).
 */
class TestBadUnique extends TenantScopedTable {}
