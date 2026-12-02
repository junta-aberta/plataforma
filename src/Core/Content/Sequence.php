<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use Nata\ORM\Table;
use Throwable;

/**
 * Numbers per tenant (issue n.º 12, atestado n.º 7/2026): the next number is
 * the highest one plus one, read through the table (so within the tenant).
 *
 * The column has a UNIQUE index starting with tenant_id, so two requests that
 * get the same number at the same time cannot both save: the second fails and
 * retry() runs it again with the next number.
 */
class Sequence {

/**
 * Next number of a column, within the conditions (e.g. the same year).
 *
 * @param \Nata\ORM\Table $table Table (scoped to the tenant).
 * @param string $column Column of the number.
 * @param array $conditions Extra conditions.
 * @return int
 */
    public static function next(Table $table, string $column, array $conditions = []): int {
        $alias = $table->alias();
        $query = $table->find();
        // A plain 'MAX(...)' string would be selected as a literal: func() makes the SQL function.
        $query->select(['highest' => $query->func()->max($alias . '.' . $column)])->hydrate(false);
        if ($conditions !== []) {
            $query->andWhere($conditions);
        }
        $row = $query->first();

        return (int)($row['highest'] ?? 0) + 1;
    }

/**
 * Runs a save that takes a number, again when it fails on a number taken in
 * the meantime (at most $attempts times).
 *
 * @param callable $save Saves with a fresh number; returns the entity or throws.
 * @param int $attempts Attempts.
 * @return mixed What $save returns.
 * @throws \Throwable The last failure, or any failure other than a duplicate.
 */
    public static function retry(callable $save, int $attempts = 3): mixed {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $save();
            } catch (Throwable $exception) {
                if ($attempt >= $attempts || !self::isDuplicate($exception)) {
                    throw $exception;
                }
            }
        }
    }

/**
 * Whether a failure is a duplicate value of a UNIQUE index (MySQL 1062, SQLSTATE 23000).
 *
 * @param \Throwable $exception Failure (or one it wraps).
 * @return bool
 */
    public static function isDuplicate(Throwable $exception): bool {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if (str_contains($current->getMessage(), "Duplicate entry") || str_contains($current->getMessage(), "1062")) {
                return true;
            }
        }

        return false;
    }

}
