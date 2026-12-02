<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Model\Entity;

use Domain\Issues\Model\Table\Issues;
use Nata\Core\Configure;
use Nata\ORM\Entity;

/**
 * An issue reported by someone.
 */
class Issue extends Entity {

/**
 * Status label (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        return Issues::STATUS_LABELS[(string)$this->status] ?? (string)$this->status;
    }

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
 * Whether the issue is closed (resolved or not accepted).
 *
 * @return bool
 */
    public function isClosed(): bool {
        return in_array($this->status, [Issues::RESOLVED, Issues::REJECTED], true);
    }

}
