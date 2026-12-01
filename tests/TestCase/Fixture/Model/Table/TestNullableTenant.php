<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Table whose tenant_id accepts NULL (invalid schema).
 */
class TestNullableTenant extends TenantScopedTable {}
