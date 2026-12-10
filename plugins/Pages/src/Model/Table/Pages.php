<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pages\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Pages: table pages (domain table, scoped by tenant). Institutional pages
 * ("A freguesia", "Contactos"...), shown only when published.
 */
class Pages extends TenantScopedTable {

/**
 * The photos of a page (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published pages, by title.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Pages.published' => 1])
            ->order(['Pages.title' => 'ASC', 'Pages.id' => 'ASC']);
    }

}
