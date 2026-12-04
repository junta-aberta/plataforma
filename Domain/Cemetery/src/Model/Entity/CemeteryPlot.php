<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Model\Entity;

use Domain\Cemetery\Model\Table\CemeteryPlots;
use Nata\ORM\Entity;

/**
 * A plot of a cemetery.
 */
class CemeteryPlot extends Entity {

/**
 * Type label (pt-PT).
 *
 * @return string
 */
    public function typeLabel(): string {
        return CemeteryPlots::TYPES[(string)$this->type] ?? (string)$this->type;
    }

/**
 * Status label (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        return CemeteryPlots::STATUSES[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Where it is, as written on site: "Talhão A, n.º 12" or "N.º 12".
 *
 * @return string
 */
    public function location(): string {
        $section = trim((string)$this->section);

        return ($section === '' ? '' : $section . ', ') . 'n.º ' . $this->number;
    }

/**
 * Type and location: "Sepultura, Talhão A, n.º 12".
 *
 * @return string
 */
    public function label(): string {
        return $this->typeLabel() . ', ' . $this->location();
    }

}
