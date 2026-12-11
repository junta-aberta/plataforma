<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Places\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Places of interest of the freguesia: table places (domain table, scoped by
 * tenant). Its photos are the association 'Photos' (App\Core\Files\Photos).
 */
class Places extends TenantScopedTable {

/**
 * Categories: stored value => [label (pt-PT), slug of the public filter
 * (?categoria=)], in the order they are shown.
 *
 * @var array<string, array{label: string, slug: string}>
 */
    public const CATEGORIES = [
        'heritage' => ['label' => 'Património', 'slug' => 'patrimonio'],
        'religious' => ['label' => 'Igrejas e capelas', 'slug' => 'igrejas-e-capelas'],
        'culture' => ['label' => 'Museus e cultura', 'slug' => 'cultura'],
        'nature' => ['label' => 'Natureza e paisagem', 'slug' => 'natureza'],
        'leisure' => ['label' => 'Lazer e desporto', 'slug' => 'lazer'],
        'festivities' => ['label' => 'Festas e tradições', 'slug' => 'festas'],
        'other' => ['label' => 'Outros', 'slug' => 'outros'],
    ];

/**
 * What there can be on the spot: stored value => label (pt-PT), in the order
 * they are shown.
 *
 * @var array<string, string>
 */
    public const FACILITIES = [
        'parking' => 'Estacionamento',
        'toilets' => 'Casas de banho',
        'picnic' => 'Mesas para merendas',
        'playground' => 'Parque infantil',
        'drinking_water' => 'Água potável',
        'shade' => 'Sombra',
        'wheelchair' => 'Acessível em cadeira de rodas',
        'guided_visits' => 'Visitas guiadas',
    ];

/**
 * The photos of a place (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published places, in the junta's order, then by name, with their photos.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Places.published' => 1])
            ->contain([Photos::ASSOCIATION])
            ->order(['Places.position' => 'ASC', 'Places.name' => 'ASC', 'Places.id' => 'ASC']);
    }

/**
 * Key of a category by the slug of the public filter.
 *
 * @param string $slug Slug (?categoria=).
 * @return string|null Category, or null when unknown.
 */
    public static function categoryBySlug(string $slug): ?string {
        foreach (self::CATEGORIES as $category => $definition) {
            if ($definition['slug'] === $slug) {
                return $category;
            }
        }

        return null;
    }

/**
 * The categories with published places, in the order of CATEGORIES (for the
 * filter: a category without places is not offered).
 *
 * @return array<string, array{label: string, slug: string}>
 */
    public function publishedCategories(): array {
        $used = [];
        foreach ($this->find('published')->select(['Places.category'])->hydrate(false)->toArray() as $row) {
            $used[(string)$row['category']] = true;
        }

        return array_intersect_key(self::CATEGORIES, $used);
    }

/**
 * A coordinate as typed (a comma or a point as the decimal separator), or
 * null when empty or not a number.
 *
 * @param mixed $value Value.
 * @return float|null
 */
    public static function coordinate($value): ?float {
        $text = str_replace(',', '.', trim((string)$value));
        if ($text === '' || !is_numeric($text)) {
            return null;
        }

        return round((float)$text, 6);
    }

}
