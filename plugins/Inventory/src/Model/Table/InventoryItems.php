<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Inventory\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;

/**
 * The assets of the freguesia: table inventory_items (domain table, scoped by
 * tenant). The photos of an asset are the association 'Photos'
 * (App\Core\Files\Photos).
 */
class InventoryItems extends TenantScopedTable {

/**
 * The photos of an asset (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Kinds of assets: stored value => label (pt-PT). The same for every junta.
 *
 * @var array<string, string>
 */
    public const CATEGORIES = [
        'buildings' => 'Edifícios',
        'land' => 'Terrenos',
        'vehicles' => 'Viaturas',
        'it' => 'Equipamento informático',
        'furniture' => 'Mobiliário',
        'machinery' => 'Máquinas e ferramentas',
        'playground' => 'Parques infantis',
        'urban' => 'Mobiliário urbano',
        'other' => 'Outros',
    ];

/**
 * States of an asset: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const STATUSES = [
        'in_use' => 'Em uso',
        'stored' => 'Guardado',
        'repair' => 'Em reparação',
        'lent' => 'Emprestado',
        'written_off' => 'Abatido',
    ];

}
