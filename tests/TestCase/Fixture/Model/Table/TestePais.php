<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Pais de teste (associação hasMany com TesteFilhos).
 */
class TestePais extends TenantScopedTable {

/**
 * Associações.
 *
 * @var array
 */
    public $hasMany = [
        'TesteFilhos' => ['className' => TesteFilhos::class, 'foreignKey' => 'teste_pai_id'],
    ];

}
