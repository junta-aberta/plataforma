<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Model\Table;

use App\Core\Calendar\BusinessDays;
use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use DateTimeInterface;
use Nata\ORM\Query;

/**
 * Work done by the junta: table activity_entries (domain table, scoped by
 * tenant). Its photos are the association 'Photos' (App\Core\Files\Photos).
 */
class ActivityEntries extends TenantScopedTable {

/**
 * Categories: stored value => [label (pt-PT), slug of the public filter
 * (?categoria=)], in the order they are shown.
 *
 * @var array<string, array{label: string, slug: string}>
 */
    public const CATEGORIES = [
        'works' => ['label' => 'Obras', 'slug' => 'obras'],
        'cleaning' => ['label' => 'Limpeza e manutenção', 'slug' => 'limpeza'],
        'support' => ['label' => 'Apoios', 'slug' => 'apoios'],
        'events' => ['label' => 'Eventos', 'slug' => 'eventos'],
        'other' => ['label' => 'Outros', 'slug' => 'outros'],
    ];

/**
 * Names of the months (pt-PT), for the headings and the filter.
 *
 * @var array<int, string>
 */
    public const MONTHS = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

/**
 * The photos of a piece of work (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published entries of work already done (never a future day), the latest
 * first, with their photos.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['ActivityEntries.published' => 1, 'ActivityEntries.done_on <=' => BusinessDays::today()])
            ->contain([Photos::ASSOCIATION])
            ->order(['ActivityEntries.done_on' => 'DESC', 'ActivityEntries.id' => 'DESC']);
    }

/**
 * The months with published entries, the latest first: "AAAA-MM" => label
 * ("Novembro de 2026").
 *
 * @return array<string, string>
 */
    public function publishedMonths(): array {
        $months = [];
        foreach ($this->find('published')->select(['ActivityEntries.done_on'])->hydrate(false)->toArray() as $row) {
            $month = substr((string)($row['done_on'] instanceof DateTimeInterface ? $row['done_on']->format('Y-m-d') : $row['done_on']), 0, 7);
            $months[$month] = self::monthLabel($month);
        }

        return $months;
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
 * Label of a month: "2026-11" => "Novembro de 2026".
 *
 * @param string $month AAAA-MM.
 * @return string
 */
    public static function monthLabel(string $month): string {
        return sprintf('%s de %s', ucfirst(self::MONTHS[(int)substr($month, 5, 2)] ?? ''), substr($month, 0, 4));
    }

}
