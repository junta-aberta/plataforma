<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Associations\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Associations and institutions of the freguesia: table associations (domain
 * table, scoped by tenant). The logo is the association 'Photos'
 * (App\Core\Files\Photos), with one photo at most.
 */
class Associations extends TenantScopedTable {

/**
 * Kinds: stored value => [label (pt-PT), slug of the public filter (?tipo=)],
 * in the order they are shown.
 *
 * @var array<string, array{label: string, slug: string}>
 */
    public const KINDS = [
        'sport' => ['label' => 'Desporto', 'slug' => 'desporto'],
        'culture' => ['label' => 'Cultura e recreio', 'slug' => 'cultura'],
        'scouts' => ['label' => 'Escuteiros', 'slug' => 'escuteiros'],
        'parents' => ['label' => 'Associações de pais', 'slug' => 'associacoes-de-pais'],
        'social' => ['label' => 'Apoio social', 'slug' => 'apoio-social'],
        'youth' => ['label' => 'Juventude', 'slug' => 'juventude'],
        'religious' => ['label' => 'Religiosas', 'slug' => 'religiosas'],
        'other' => ['label' => 'Outras', 'slug' => 'outras'],
    ];

/**
 * Most photos of an association: its logo.
 *
 * @var int
 */
    public const MAX_LOGOS = 1;

/**
 * The logo of an association (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published associations, in the junta's order, then by name, with the logo.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Associations.published' => 1])
            ->contain([Photos::ASSOCIATION])
            ->order(['Associations.position' => 'ASC', 'Associations.name' => 'ASC', 'Associations.id' => 'ASC']);
    }

/**
 * Key of a kind by the slug of the public filter.
 *
 * @param string $slug Slug (?tipo=).
 * @return string|null Kind, or null when unknown.
 */
    public static function kindBySlug(string $slug): ?string {
        foreach (self::KINDS as $kind => $definition) {
            if ($definition['slug'] === $slug) {
                return $kind;
            }
        }

        return null;
    }

/**
 * The kinds with published associations, in the order of KINDS (for the
 * filter: a kind without associations is not offered).
 *
 * @return array<string, array{label: string, slug: string}>
 */
    public function publishedKinds(): array {
        $used = [];
        foreach ($this->find('published')->select(['Associations.kind'])->hydrate(false)->toArray() as $row) {
            $used[(string)$row['kind']] = true;
        }

        return array_intersect_key(self::KINDS, $used);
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
