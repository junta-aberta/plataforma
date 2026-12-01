<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Test children (belongsTo TestParents, composite FK).
 */
class TestChildren extends TenantScopedTable {

/**
 * Associations.
 *
 * @var array
 */
    public $belongsTo = [
        'TestParents' => ['className' => TestParents::class, 'foreignKey' => 'test_parent_id'],
    ];

}
