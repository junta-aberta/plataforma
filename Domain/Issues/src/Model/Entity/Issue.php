<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Model\Entity;

use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * An issue reported by someone.
 */
class Issue extends Entity {

/**
 * Category label (pt-PT), from Issues.categories.
 *
 * @return string
 */
    public function categoryLabel(): string {
        return (string)(Configure::read('Issues.categories.' . $this->category) ?? $this->category);
    }

/**
 * Whether the reporter gave the location of the device.
 *
 * @return bool
 */
    public function hasLocation(): bool {
        return $this->latitude !== null && $this->longitude !== null && $this->latitude !== '' && $this->longitude !== '';
    }

/**
 * Link to the location on OpenStreetMap (a plain link, opened by whoever
 * clicks it: no map is loaded by the site).
 *
 * @return string|null
 */
    public function mapUrl(): ?string {
        if (!$this->hasLocation()) {
            return null;
        }
        $latitude = number_format((float)$this->latitude, 6, '.', '');
        $longitude = number_format((float)$this->longitude, 6, '.', '');

        return sprintf('https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=18/%s/%s', $latitude, $longitude, $latitude, $longitude);
    }

/**
 * Number as shown to people ("Ocorrência n.º 12").
 *
 * @return string
 */
    public function reference(): string {
        return sprintf('Ocorrência n.º %d', (int)$this->number);
    }

}
