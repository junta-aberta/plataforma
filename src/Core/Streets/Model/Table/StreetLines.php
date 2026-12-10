<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Streets\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Lines of the streets of the freguesia, from OpenStreetMap (table
 * street_lines): the street nearest to a point of the map
 * (App\Core\Streets\StreetMap::nearestStreet()).
 */
class StreetLines extends TenantScopedTable {

/**
 * Lines whose bounding box comes within a margin of a point.
 *
 * @param float $latitude Latitude.
 * @param float $longitude Longitude.
 * @param float $latitudeMargin Margin in degrees of latitude.
 * @param float $longitudeMargin Margin in degrees of longitude.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function near(float $latitude, float $longitude, float $latitudeMargin, float $longitudeMargin): array {
        return $this->find()->where([
            'StreetLines.min_latitude <=' => $latitude + $latitudeMargin,
            'StreetLines.max_latitude >=' => $latitude - $latitudeMargin,
            'StreetLines.min_longitude <=' => $longitude + $longitudeMargin,
            'StreetLines.max_longitude >=' => $longitude - $longitudeMargin,
        ])->toArray();
    }

}
