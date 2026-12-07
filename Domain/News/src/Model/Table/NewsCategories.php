<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * News: table news_categories (domain table, scoped by tenant). The categories
 * of the news are the tenant's own (managed in /gestao/noticias/categorias);
 * the public list of the news can be filtered by one (?categoria=<slug>).
 */
class NewsCategories extends TenantScopedTable {

/**
 * The categories in their order.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findOrdered(Query $query, array $options): Query {
        return $query->order(['NewsCategories.position' => 'ASC', 'NewsCategories.name' => 'ASC']);
    }

/**
 * Id => name of the categories, in their order (options of the select of the
 * news form).
 *
 * @return array<int, string>
 */
    public function options(): array {
        $options = [];
        foreach ($this->find('ordered')->toArray() as $category) {
            $options[(int)$category->id] = (string)$category->name;
        }

        return $options;
    }

/**
 * Position for a new category: after the last one.
 *
 * @return int
 */
    public function nextPosition(): int {
        $query = $this->find();
        $row = $query->select(['highest' => $query->func()->max('NewsCategories.position')])->hydrate(false)->first();

        return (int)($row['highest'] ?? 0) + 1;
    }

}
