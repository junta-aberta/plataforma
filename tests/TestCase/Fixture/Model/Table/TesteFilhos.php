<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Filhos de teste (belongsTo TestePais, FK composta).
 */
class TesteFilhos extends TenantScopedTable {

/**
 * Associações.
 *
 * @var array
 */
    public $belongsTo = [
        'TestePais' => ['className' => TestePais::class, 'foreignKey' => 'teste_pai_id'],
    ];

}
