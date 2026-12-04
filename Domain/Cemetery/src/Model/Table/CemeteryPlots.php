<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Plots of the cemeteries (graves, tombs, ossuaries, niches): table
 * cemetery_plots (domain table, scoped by tenant).
 */
class CemeteryPlots extends TenantScopedTable {

/**
 * Types of plot: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const TYPES = [
        'grave' => 'Sepultura',
        'tomb' => 'Jazigo',
        'ossuary' => 'Ossário',
        'niche' => 'Gavetão',
    ];

/**
 * Statuses: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const STATUSES = [
        'free' => 'Livre',
        'occupied' => 'Ocupada',
        'reserved' => 'Reservada',
        'unavailable' => 'Indisponível',
    ];

/**
 * Number of plots per status: status => count (every status, 0 included).
 *
 * @param int|null $cemeteryId Only this cemetery (null: all).
 * @return array<string, int>
 */
    public function countByStatus(?int $cemeteryId = null): array {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        $query = $this->find()->select(['CemeteryPlots.status']);
        if ($cemeteryId !== null) {
            $query->andWhere(['CemeteryPlots.cemetery_id' => $cemeteryId]);
        }
        foreach ($query->hydrate(false)->toArray() as $row) {
            if (isset($counts[$row['status']])) {
                $counts[$row['status']]++;
            }
        }

        return $counts;
    }

/**
 * Whether another plot of the cemetery has this section and number.
 *
 * @param int $cemeteryId Cemetery.
 * @param string $section Section.
 * @param string $number Number.
 * @param int|null $exceptId Plot being edited.
 * @return bool
 */
    public function isTaken(int $cemeteryId, string $section, string $number, ?int $exceptId = null): bool {
        $conditions = [
            'CemeteryPlots.cemetery_id' => $cemeteryId,
            'CemeteryPlots.section' => $section,
            'CemeteryPlots.number' => $number,
        ];
        if ($exceptId !== null) {
            $conditions['CemeteryPlots.id !='] = $exceptId;
        }

        return $this->exists($conditions);
    }

}
