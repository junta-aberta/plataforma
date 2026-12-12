<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Places\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;
use Places\Model\Table\Places;

/**
 * A place of interest, with its photos (HasPhotosTrait).
 */
class Place extends Entity {

    use HasPhotosTrait;

/**
 * Address of its public page.
 *
 * @return string
 */
    public function url(): string {
        return '/locais/' . $this->get('slug');
    }

/**
 * Label of its category (pt-PT).
 *
 * @return string
 */
    public function categoryLabel(): string {
        return Places::CATEGORIES[(string)$this->get('category')]['label'] ?? '';
    }

/**
 * Slug of its category, for the public filter.
 *
 * @return string
 */
    public function categorySlug(): string {
        return Places::CATEGORIES[(string)$this->get('category')]['slug'] ?? '';
    }

/**
 * Whether it has a point on the map.
 *
 * @return bool
 */
    public function hasPoint(): bool {
        return $this->get('latitude') !== null && $this->get('longitude') !== null && (string)$this->get('latitude') !== '' && (string)$this->get('longitude') !== '';
    }

/**
 * Its point as [longitude, latitude] (the order of the map), or null.
 *
 * @return array{0: float, 1: float}|null
 */
    public function point(): ?array {
        return $this->hasPoint() ? [(float)$this->get('longitude'), (float)$this->get('latitude')] : null;
    }

/**
 * Its point as "latitude,longitude" with 6 decimals, for the links to the
 * maps (or '').
 *
 * @return string
 */
    public function latLng(): string {
        return $this->hasPoint() ? sprintf('%.6F,%.6F', (float)$this->get('latitude'), (float)$this->get('longitude')) : '';
    }

/**
 * Link to the directions to it in Google Maps (from where the person is), or ''.
 *
 * @return string
 */
    public function directionsUrl(): string {
        return $this->hasPoint() ? 'https://www.google.com/maps/dir/?api=1&destination=' . $this->latLng() : '';
    }

/**
 * Link to its point in OpenStreetMap, or ''.
 *
 * @return string
 */
    public function openStreetMapUrl(): string {
        if (!$this->hasPoint()) {
            return '';
        }
        $latitude = sprintf('%.6F', (float)$this->get('latitude'));
        $longitude = sprintf('%.6F', (float)$this->get('longitude'));

        return sprintf('https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=17/%s/%s', $latitude, $longitude, $latitude, $longitude);
    }

/**
 * Its phone for a tel: link (digits and +).
 *
 * @return string
 */
    public function phoneLink(): string {
        return (string)preg_replace('/[^0-9+]/', '', (string)$this->get('phone'));
    }

/**
 * What there is on the spot: the labels of its facilities, in the order of
 * Places::FACILITIES.
 *
 * @return array<string, string>
 */
    public function facilityLabels(): array {
        $facilities = $this->get('facilities');
        if (is_string($facilities)) {
            $facilities = json_decode($facilities, true);
        }

        return array_intersect_key(Places::FACILITIES, array_flip(array_map('strval', (array)$facilities)));
    }

/**
 * The summary or, without one, the first paragraph of the description, for
 * the lists and the sharing.
 *
 * @return string
 */
    public function excerpt(): string {
        $summary = trim((string)$this->get('summary'));
        if ($summary !== '') {
            return $summary;
        }

        return trim((string)preg_replace('/\R\s*\R.*/su', '', trim((string)$this->get('description'))));
    }

}
