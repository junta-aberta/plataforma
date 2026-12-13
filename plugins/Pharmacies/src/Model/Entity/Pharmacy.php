<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Model\Entity;

use Nata\ORM\Entity;

/**
 * A pharmacy of the concelho's schedule: in this freguesia (`freguesia`
 * empty) or in another one (its name).
 */
class Pharmacy extends Entity {

/**
 * The phone number for a tel: link (digits and +).
 *
 * @return string
 */
    public function phoneLink(): string {
        return (string)preg_replace('/[^0-9+]/', '', (string)$this->phone);
    }

/**
 * The short name (the bar «agora»), or the name.
 *
 * @return string
 */
    public function shortName(): string {
        $short = trim((string)$this->get('short_name'));

        return $short !== '' ? $short : (string)$this->get('name');
    }

/**
 * Whether it is in this freguesia (no other freguesia written).
 *
 * @return bool
 */
    public function inFreguesia(): bool {
        return trim((string)$this->get('freguesia')) === '';
    }

/**
 * Whether it has a point (both coordinates).
 *
 * @return bool
 */
    public function hasPoint(): bool {
        return $this->get('latitude') !== null && $this->get('longitude') !== null && (string)$this->get('latitude') !== '' && (string)$this->get('longitude') !== '';
    }

/**
 * The point as [latitude, longitude], or null.
 *
 * @return array{0: float, 1: float}|null
 */
    public function point(): ?array {
        return $this->hasPoint() ? [(float)$this->get('latitude'), (float)$this->get('longitude')] : null;
    }

/**
 * Directions in Google Maps to the point, or to the address (a link only:
 * nothing of Google on the page).
 *
 * @return string
 */
    public function directionsUrl(): string {
        if ($this->hasPoint()) {
            return sprintf('https://www.google.com/maps/dir/?api=1&destination=%.6F,%.6F', (float)$this->get('latitude'), (float)$this->get('longitude'));
        }
        $address = trim((string)$this->get('address'));
        if ($address === '') {
            return '';
        }

        return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($address . ($this->inFreguesia() ? '' : ', ' . $this->get('freguesia')));
    }

/**
 * The point in OpenStreetMap, or an empty string.
 *
 * @return string
 */
    public function mapUrl(): string {
        if (!$this->hasPoint()) {
            return '';
        }
        $latitude = sprintf('%.6F', (float)$this->get('latitude'));
        $longitude = sprintf('%.6F', (float)$this->get('longitude'));

        return sprintf('https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=17/%s/%s', $latitude, $longitude, $latitude, $longitude);
    }

}
