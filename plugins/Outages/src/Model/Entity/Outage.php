<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Outages\Model\Entity;

use Outages\Model\Table\Outages;
use Nata\ORM\Entity;

/**
 * A planned outage.
 */
class Outage extends Entity {

/**
 * Label of the kind.
 *
 * @return string
 */
    public function kindLabel(): string {
        return Outages::KINDS[(string)$this->kind] ?? (string)$this->kind;
    }

/**
 * The affected areas, one per line as the junta wrote them, without the empty
 * lines and the spaces at the ends.
 *
 * @return array<int, string>
 */
    public function areaLines(): array {
        $lines = preg_split('/\R/u', (string)$this->area) ?: [];

        return array_values(array_filter(array_map(fn (string $line): string => trim(preg_replace('/\s+/u', ' ', $line)), $lines), fn (string $line): bool => $line !== ''));
    }

/**
 * The affected areas in one line, for the places with no room for a list (the
 * notices of the next days, «O que vem aí», the email, the management list):
 * the lines joined by "; ", so two streets never run into each other.
 *
 * @return string
 */
    public function areaText(): string {
        $parts = array_map(fn (string $line): string => rtrim($line, ';,.'), $this->areaLines());

        return implode('; ', $parts);
    }

}
