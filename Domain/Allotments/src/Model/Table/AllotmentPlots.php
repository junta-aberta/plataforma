<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Plots of the community gardens: table allotment_plots (domain table, scoped
 * by tenant). A plot is taken while an application has it and has not
 * released it.
 */
class AllotmentPlots extends TenantScopedTable {

/**
 * The plots of a garden, in natural order of the code (A2 before A10).
 *
 * @param int $gardenId Garden.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function ofGarden(int $gardenId): array {
        $plots = $this->find()->where(['AllotmentPlots.garden_id' => $gardenId])->toArray();
        usort($plots, fn ($first, $second) => strnatcasecmp((string)$first->code, (string)$second->code));

        return $plots;
    }

/**
 * Codes of the plots of a garden: id => code.
 *
 * @param int $gardenId Garden.
 * @return array<int, string>
 */
    public function codes(int $gardenId): array {
        $codes = [];
        foreach ($this->ofGarden($gardenId) as $plot) {
            $codes[(int)$plot->id] = (string)$plot->code;
        }

        return $codes;
    }

}
