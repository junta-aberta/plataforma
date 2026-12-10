<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Highlights\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Highlights of the home page: table highlights (domain table, scoped by tenant).
 * The photo of a highlight is the association 'Photos' (App\Core\Files\Photos).
 */
class Highlights extends TenantScopedTable {

/**
 * The photo of a highlight (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Published highlights, in their order, with their photos.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['Highlights.published' => 1])
            ->contain([Photos::ASSOCIATION])
            ->order(['Highlights.position' => 'ASC', 'Highlights.id' => 'ASC']);
    }

/**
 * Moves a highlight one place up or down in the order. The positions are
 * renumbered 1..n first, so that gaps and repeated numbers never block a move.
 *
 * @param int $id Highlight.
 * @param int $direction -1 (up) or 1 (down).
 * @return bool Whether it moved.
 */
    public function move(int $id, int $direction): bool {
        $ids = [];
        foreach ($this->find()->select(['Highlights.id'])->order(['Highlights.position' => 'ASC', 'Highlights.id' => 'ASC'])->hydrate(false)->toArray() as $row) {
            $ids[] = (int)$row['id'];
        }
        $index = array_search($id, $ids, true);
        $target = $index === false ? false : $index + $direction;
        if ($index === false || $target < 0 || $target >= count($ids)) {
            return false;
        }
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        foreach ($ids as $position => $highlightId) {
            $this->updateAll(['position' => $position + 1], ['id' => $highlightId]);
        }

        return true;
    }

/**
 * Removes the mark "destacar em grande" from every highlight but one (only one
 * at a time).
 *
 * @param int $id Highlight that keeps it.
 * @return void
 */
    public function unfeatureOthers(int $id): void {
        $this->updateAll(['featured' => 0], ['featured' => 1, 'id !=' => $id]);
    }

/**
 * Splits the published highlights for the home page: the one marked "em
 * grande" (shown large: with its photo only when the photo is good for the
 * large use, as a block of text otherwise) and the grid with the others (all
 * of them when none is marked: the grid is the default).
 *
 * @param array<int, \Highlights\Model\Entity\Highlight> $highlights Published highlights, in order.
 * @return array{large: \Highlights\Model\Entity\Highlight|null, grid: array<int, \Highlights\Model\Entity\Highlight>}
 */
    public static function forHomePage(array $highlights): array {
        $large = null;
        $grid = [];
        foreach ($highlights as $highlight) {
            if ($large === null && $highlight->featured) {
                $large = $highlight;
            } else {
                $grid[] = $highlight;
            }
        }

        return ['large' => $large, 'grid' => $grid];
    }

/**
 * Position for a new highlight: after the last one.
 *
 * @return int
 */
    public function nextPosition(): int {
        $query = $this->find();
        $row = $query->select(['highest' => $query->func()->max('Highlights.position')])->hydrate(false)->first();

        return (int)($row['highest'] ?? 0) + 1;
    }

}
