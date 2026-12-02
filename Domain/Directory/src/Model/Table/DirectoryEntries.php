<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Directory\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\Core\Configure;
use Nata\ORM\Query;

/**
 * Directory of the freguesia: table directory_entries (domain table, scoped by
 * tenant).
 */
class DirectoryEntries extends TenantScopedTable {

/**
 * Published entries, by category (in the order of Directory.categories), then
 * by their order and name.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['DirectoryEntries.published' => 1])
            ->order(['DirectoryEntries.position' => 'ASC', 'DirectoryEntries.name' => 'ASC']);
    }

/**
 * Published entries grouped by category, in the order of Directory.categories.
 *
 * @param string $category Only this category ('' for all).
 * @return array<string, array<int, \Nata\ORM\Entity>> Category => entries (only non-empty ones).
 */
    public function byCategory(string $category = ''): array {
        $query = $this->find('published');
        if ($category !== '') {
            $query->andWhere(['DirectoryEntries.category' => $category]);
        }
        $groups = array_fill_keys(array_keys((array)Configure::read('Directory.categories')), []);
        foreach ($query->toArray() as $entry) {
            $groups[(string)$entry->category][] = $entry;
        }

        return array_filter($groups);
    }

}
