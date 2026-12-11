<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Highlights\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Highlights\Model\Entity\Highlight;
use Nata\Core\Configure;
use Nata\Event\Event;
use Nata\ORM\Entity;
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
 * The moment of the publication, from which the review counts: set when a
 * highlight is published (also by the seed or an import), forgotten when it
 * is hidden, and set anew when an ended one gets a new end (or none).
 *
 * @param \Nata\Event\Event $event Model.beforeSave event.
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    public function beforeSave(Event $event, Entity $entity): void {
        if (!(int)$entity->get('published')) {
            $entity->set('published_at', null);

            return;
        }
        $reopened = !$entity->isNew() && Highlight::isPast($entity->getOriginal('ends_at')) && !Highlight::isPast($entity->get('ends_at'));
        if (empty($entity->get('published_at')) || $reopened) {
            $entity->set('published_at', gmdate('Y-m-d H:i:s'));
        }
    }

/**
 * Published highlights that have not ended, in their order, with their
 * photos. An ended one (ends_at in the past) leaves the site by itself.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: 'now' (DateTimeImmutable) for the tests.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        $now = self::_utc($options['now'] ?? null)->format('Y-m-d H:i:s');

        return $query
            ->where(['Highlights.published' => 1])
            ->andWhere(['OR' => ['Highlights.ends_at IS' => null, 'Highlights.ends_at >' => $now]])
            ->contain([Photos::ASSOCIATION])
            ->order(['Highlights.position' => 'ASC', 'Highlights.id' => 'ASC']);
    }

/**
 * Highlights to review: published, without an end, published more than
 * Highlights.reviewDays ago and not kept in that time either ("Manter"
 * silences the review for the same number of days).
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: 'now' (DateTimeImmutable) for the tests.
 * @return \Nata\ORM\Query
 */
    public function findToReview(Query $query, array $options): Query {
        $limit = self::reviewLimit($options['now'] ?? null)->format('Y-m-d H:i:s');

        return $query
            ->where(['Highlights.published' => 1, 'Highlights.ends_at IS' => null, 'Highlights.published_at <=' => $limit])
            ->andWhere(['OR' => ['Highlights.kept_at IS' => null, 'Highlights.kept_at <=' => $limit]])
            ->order(['Highlights.published_at' => 'ASC', 'Highlights.id' => 'ASC']);
    }

/**
 * Ends a highlight now: it leaves the site and stays in the management as ended.
 *
 * @param int $id Highlight.
 * @param \DateTimeImmutable|null $now Now; null: the current time.
 * @return void
 */
    public function end(int $id, ?DateTimeImmutable $now = null): void {
        $this->updateAll(['ends_at' => self::_utc($now)->format('Y-m-d H:i:s')], ['id' => $id]);
    }

/**
 * Keeps a highlight without an end: the review comes back after
 * Highlights.reviewDays.
 *
 * @param int $id Highlight.
 * @param \DateTimeImmutable|null $now Now; null: the current time.
 * @return void
 */
    public function keep(int $id, ?DateTimeImmutable $now = null): void {
        $this->updateAll(['kept_at' => self::_utc($now)->format('Y-m-d H:i:s')], ['id' => $id]);
    }

/**
 * Moment before which a highlight published (or kept) needs a review.
 *
 * @param \DateTimeImmutable|null $now Now; null: the current time.
 * @return \DateTimeImmutable UTC.
 */
    public static function reviewLimit(?DateTimeImmutable $now = null): DateTimeImmutable {
        return self::_utc($now)->modify(sprintf('-%d days', (int)Configure::read('Highlights.reviewDays')));
    }

/**
 * The given moment in UTC, or the current one.
 *
 * @param \DateTimeImmutable|null $moment Moment.
 * @return \DateTimeImmutable
 */
    private static function _utc(?DateTimeImmutable $moment): DateTimeImmutable {
        $utc = new DateTimeZone('UTC');

        return $moment === null ? new DateTimeImmutable('now', $utc) : $moment->setTimezone($utc);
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
