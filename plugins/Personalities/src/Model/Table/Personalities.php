<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Personalities\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Personalities of the freguesia: table personalities (domain table, scoped
 * by tenant). The photo is the association 'Photos' (App\Core\Files\Photos),
 * with one photo at most.
 */
class Personalities extends TenantScopedTable {

/**
 * Kinds: stored value => [label (pt-PT), slug of the public filter (?tipo=)],
 * in the order they are shown.
 *
 * @var array<string, array{label: string, slug: string}>
 */
    public const KINDS = [
        'letters' => ['label' => 'Letras', 'slug' => 'letras'],
        'arts' => ['label' => 'Artes e música', 'slug' => 'artes'],
        'sport' => ['label' => 'Desporto', 'slug' => 'desporto'],
        'benefactor' => ['label' => 'Benfeitores', 'slug' => 'benfeitores'],
        'religious' => ['label' => 'Vida religiosa', 'slug' => 'vida-religiosa'],
        'public' => ['label' => 'Vida pública', 'slug' => 'vida-publica'],
        'science' => ['label' => 'Ciência e ensino', 'slug' => 'ciencia-e-ensino'],
        'other' => ['label' => 'Outras', 'slug' => 'outras'],
    ];

/**
 * Most photos of a personality.
 *
 * @var int
 */
    public const MAX_PHOTOS = 1;

/**
 * The photo of a personality (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published personalities, in the junta's order, then by name, with the
 * photo. A living person (no year of death) only with the consent.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Personalities.published' => 1, 'OR' => ['Personalities.died_year IS NOT' => null, 'Personalities.living_consent' => 1]])
            ->contain([Photos::ASSOCIATION])
            ->order(['Personalities.position' => 'ASC', 'Personalities.name' => 'ASC', 'Personalities.id' => 'ASC']);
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
 * The kinds with published personalities, in the order of KINDS (for the
 * filter: a kind without people is not offered).
 *
 * @return array<string, array{label: string, slug: string}>
 */
    public function publishedKinds(): array {
        $used = [];
        foreach ($this->find('published')->select(['Personalities.kind'])->hydrate(false)->toArray() as $row) {
            $used[(string)$row['kind']] = true;
        }

        return array_intersect_key(self::KINDS, $used);
    }

}
