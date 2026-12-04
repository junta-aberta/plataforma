<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Inventory\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeInterface;

/**
 * The history of the assets: table inventory_events (domain table, scoped by
 * tenant).
 */
class InventoryEvents extends TenantScopedTable {

/**
 * Kinds of records: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'maintenance' => 'Manutenção',
        'inspection' => 'Inspeção',
        'repair' => 'Reparação',
        'move' => 'Mudança de local',
        'loan' => 'Empréstimo',
        'other' => 'Outro',
    ];

/**
 * The history of an asset, newest first.
 *
 * @param int $itemId Asset.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofItem(int $itemId): array {
        return $this->find()
            ->where(['InventoryEvents.item_id' => $itemId])
            ->order(['InventoryEvents.happened_on' => 'DESC', 'InventoryEvents.id' => 'DESC'])
            ->toArray();
    }

/**
 * The next maintenance or inspection of each asset not written off that is
 * due until a day: of each asset, only its latest record with a next date.
 *
 * @param string $until Last day (Y-m-d).
 * @param array<int, int> $activeItemIds Assets not written off.
 * @return array<int, \Nata\ORM\Entity> By asset id.
 */
    public function dueUntil(string $until, array $activeItemIds): array {
        if ($activeItemIds === []) {
            return [];
        }
        $latest = [];
        $events = $this->find()
            ->where(['InventoryEvents.next_due_on IS NOT' => null, 'InventoryEvents.item_id IN' => $activeItemIds])
            ->order(['InventoryEvents.happened_on' => 'DESC', 'InventoryEvents.id' => 'DESC'])
            ->toArray();
        foreach ($events as $event) {
            $latest[(int)$event->item_id] ??= $event;
        }
        $due = array_filter($latest, fn ($event) => self::ymd($event->next_due_on) <= $until);
        uasort($due, fn ($first, $second) => self::ymd($first->next_due_on) <=> self::ymd($second->next_due_on));

        return $due;
    }

/**
 * A date value as Y-m-d.
 *
 * @param mixed $value Date.
 * @return string
 */
    public static function ymd(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

}
