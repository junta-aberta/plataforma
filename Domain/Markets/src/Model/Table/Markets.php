<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Fairs and periodic markets: table markets (domain table, scoped by tenant).
 */
class Markets extends TenantScopedTable {

/**
 * What a vendor sells: stored value => label (pt-PT). The same for every junta.
 *
 * @var array<string, string>
 */
    public const PRODUCTS = [
        'produce' => 'Produtos agrícolas e hortícolas',
        'food' => 'Produtos alimentares (doces, queijos, enchidos, pão)',
        'crafts' => 'Artesanato',
        'antiques' => 'Antiguidades e velharias',
        'clothing' => 'Vestuário e acessórios',
        'plants' => 'Plantas e flores',
        'other' => 'Outro',
    ];

/**
 * Slugs that are paths of the module, never given to a market.
 *
 * @var array<int, string>
 */
    public const RESERVED_SLUGS = ['candidatura', 'enviada', 'acompanhar'];

/**
 * Published markets, by name.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Markets.published' => 1])
            ->order(['Markets.name' => 'ASC']);
    }

/**
 * Every market of the tenant: id => name.
 *
 * @return array<int, string>
 */
    public function names(): array {
        $names = [];
        foreach ($this->find()->order(['Markets.name' => 'ASC'])->toArray() as $market) {
            $names[(int)$market->id] = (string)$market->name;
        }

        return $names;
    }

}
