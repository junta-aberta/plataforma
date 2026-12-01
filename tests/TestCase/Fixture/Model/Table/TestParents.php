<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Test parents (hasMany association with TestChildren).
 */
class TestParents extends TenantScopedTable {

/**
 * Associations.
 *
 * @var array
 */
    public $hasMany = [
        'TestChildren' => ['className' => TestChildren::class, 'foreignKey' => 'test_parent_id'],
    ];

}
