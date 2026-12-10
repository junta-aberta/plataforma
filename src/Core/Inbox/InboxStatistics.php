<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox;

use App\Core\Inbox\Model\Table\InboxItems;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Figures of the inbox of the current tenant, for the public indicators: how
 * many requests reached the junta in a period, how many were resolved, the
 * average time to the first answer and to the end, and how many ended within
 * the deadline, in total and by type. Only counts and averages: never who
 * asked, what, or any text.
 *
 * Only the types of the enabled features count. A request counts in the
 * period it was received; the times are of those received in the period that
 * already had the answer or the end.
 */
class InboxStatistics {

/**
 * Seconds in a day.
 *
 * @var int
 */
    private const DAY = 86400;

/**
 * Ids per IN of the query of the history.
 *
 * @var int
 */
    private const CHUNK = 500;

/**
 * Figures of the requests received in a period.
 *
 * @param \DateTimeImmutable $from Start (included).
 * @param \DateTimeImmutable $to End (excluded).
 * @return array{received: int, done: int, rejected: int, open: int, averageDaysToAnswer: float|null, averageDaysToClose: float|null, withDeadline: int, onTime: int, types: array<string, array{label: string, received: int, done: int, rejected: int, open: int, averageDaysToClose: float|null}>}
 */
    public static function summary(DateTimeImmutable $from, DateTimeImmutable $to): array {
        $types = InboxTypes::enabled();
        $summary = ['received' => 0, 'done' => 0, 'rejected' => 0, 'open' => 0, 'averageDaysToAnswer' => null, 'averageDaysToClose' => null, 'withDeadline' => 0, 'onTime' => 0, 'types' => []];
        if ($types === []) {
            return $summary;
        }
        foreach ($types as $type => $label) {
            $summary['types'][$type] = ['label' => $label, 'received' => 0, 'done' => 0, 'rejected' => 0, 'open' => 0, 'averageDaysToClose' => null];
        }
        $items = TableRegistry::get('Inbox.InboxItems')->find()
            ->select(['InboxItems.id', 'InboxItems.type', 'InboxItems.status', 'InboxItems.due_on', 'InboxItems.closed_at', 'InboxItems.created'])
            ->andWhere([
                'InboxItems.type IN' => array_keys($types),
                'InboxItems.created >=' => self::_utc($from),
                'InboxItems.created <' => self::_utc($to),
            ])
            ->hydrate(false)
            ->toArray();
        if ($items === []) {
            return $summary;
        }

        $closeDays = [];
        $closeDaysByType = [];
        $received = [];
        foreach ($items as $item) {
            $type = (string)$item['type'];
            $created = self::_timestamp($item['created']);
            $received[(int)$item['id']] = $created;
            $summary['received']++;
            $summary['types'][$type]['received']++;
            $status = (string)$item['status'];
            $bucket = match ($status) {
                InboxItems::DONE => 'done',
                InboxItems::REJECTED => 'rejected',
                default => 'open',
            };
            $summary[$bucket]++;
            $summary['types'][$type][$bucket]++;
            if ($bucket === 'open' || $item['closed_at'] === null) {
                continue;
            }
            $closed = self::_timestamp($item['closed_at']);
            $days = max(0, $closed - $created) / self::DAY;
            $closeDays[] = $days;
            $closeDaysByType[$type][] = $days;
            if ($status === InboxItems::DONE && $item['due_on'] !== null) {
                $summary['withDeadline']++;
                if (self::_localDay($closed) <= self::_date($item['due_on'])) {
                    $summary['onTime']++;
                }
            }
        }
        $summary['averageDaysToClose'] = self::_average($closeDays);
        foreach ($closeDaysByType as $type => $days) {
            $summary['types'][$type]['averageDaysToClose'] = self::_average($days);
        }
        $summary['averageDaysToAnswer'] = self::_average(self::_daysToAnswer($received));
        $summary['types'] = array_filter($summary['types'], fn (array $row): bool => $row['received'] > 0);

        return $summary;
    }

/**
 * The status of the requests of a module, for its own indicators (e.g. the
 * issues by category): source id => status.
 *
 * @param string $type Type (InboxTypes).
 * @param array<int, int> $sourceIds Ids in the module's table.
 * @return array<int, string>
 */
    public static function statuses(string $type, array $sourceIds): array {
        $statuses = [];
        foreach (array_chunk(array_values(array_unique($sourceIds)), self::CHUNK) as $ids) {
            $rows = TableRegistry::get('Inbox.InboxItems')->find()
                ->select(['InboxItems.source_id', 'InboxItems.status'])
                ->andWhere(['InboxItems.type' => $type, 'InboxItems.source_id IN' => $ids])
                ->hydrate(false)
                ->toArray();
            foreach ($rows as $row) {
                $statuses[(int)$row['source_id']] = (string)$row['status'];
            }
        }

        return $statuses;
    }

/**
 * The years with requests (local), oldest first.
 *
 * @return array<int, int>
 */
    public static function years(): array {
        $table = TableRegistry::get('Inbox.InboxItems');
        $query = $table->find();
        $row = $query->select(['oldest' => $query->func()->min('InboxItems.created')])
            ->andWhere(['InboxItems.type IN' => array_keys(InboxTypes::enabled()) ?: ['']])
            ->hydrate(false)
            ->first();
        if (empty($row['oldest'])) {
            return [];
        }
        $first = (int)substr(self::_localDay(self::_timestamp($row['oldest'])), 0, 4);
        $last = (int)substr(self::_localDay(time()), 0, 4);

        return $first > $last ? [] : range($first, $last);
    }

/**
 * Days from the receipt to the first answer of the junta (a message to the
 * person, or a change of status by someone of the junta), of the requests
 * that had one.
 *
 * @param array<int, int> $received Id => receipt (timestamp).
 * @return array<int, float>
 */
    private static function _daysToAnswer(array $received): array {
        $days = [];
        $table = TableRegistry::get('Inbox.InboxEvents');
        foreach (array_chunk(array_keys($received), self::CHUNK) as $ids) {
            $query = $table->find();
            $rows = $query
                ->select(['InboxEvents.inbox_item_id', 'first' => $query->func()->min('InboxEvents.created')])
                ->andWhere([
                    'InboxEvents.inbox_item_id IN' => $ids,
                    'InboxEvents.kind IN' => ['message', 'status'],
                    'InboxEvents.user_id IS NOT' => null,
                ])
                ->groupBy(['InboxEvents.inbox_item_id'])
                ->hydrate(false)
                ->toArray();
            foreach ($rows as $row) {
                $id = (int)$row['inbox_item_id'];
                $days[] = max(0, self::_timestamp($row['first']) - $received[$id]) / self::DAY;
            }
        }

        return $days;
    }

/**
 * Average, rounded to one decimal (null without values).
 *
 * @param array<int, float> $values Values.
 * @return float|null
 */
    private static function _average(array $values): ?float {
        return $values === [] ? null : round(array_sum($values) / count($values), 1);
    }

/**
 * A stored date and time (UTC) as a timestamp.
 *
 * @param mixed $value Value.
 * @return int
 */
    private static function _timestamp(mixed $value): int {
        if ($value instanceof DateTimeInterface) {
            return $value->getTimestamp();
        }

        return (int)strtotime((string)$value . ' UTC');
    }

/**
 * A stored date as Y-m-d.
 *
 * @param mixed $value Value.
 * @return string
 */
    private static function _date(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

/**
 * The local day (Y-m-d, in Config.displayTimezone) of a timestamp.
 *
 * @param int $timestamp Timestamp.
 * @return string
 */
    private static function _localDay(int $timestamp): string {
        return (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone((string)(Configure::read('Config.displayTimezone') ?: 'Europe/Lisbon')))->format('Y-m-d');
    }

/**
 * A moment as stored (UTC).
 *
 * @param \DateTimeImmutable $moment Moment.
 * @return string
 */
    private static function _utc(DateTimeImmutable $moment): string {
        return $moment->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

}
