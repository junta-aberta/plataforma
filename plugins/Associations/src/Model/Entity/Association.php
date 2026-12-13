<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Associations\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Associations\Model\Table\Associations;
use Nata\ORM\Entity;

/**
 * An association or institution, with its logo (HasPhotosTrait: the cover).
 */
class Association extends Entity {

    use HasPhotosTrait;

/**
 * Whether it has its own page: only with a longer text (the card has the rest).
 *
 * @return bool
 */
    public function hasPage(): bool {
        return trim((string)$this->get('description')) !== '';
    }

/**
 * Address of its own page or, without one, of its card on the list.
 *
 * @return string
 */
    public function url(): string {
        return $this->hasPage() ? '/associacoes/' . $this->get('slug') : '/associacoes#' . $this->anchor();
    }

/**
 * Id of its card on the list.
 *
 * @return string
 */
    public function anchor(): string {
        return 'associacao-' . $this->get('slug');
    }

/**
 * Label of its kind (pt-PT).
 *
 * @return string
 */
    public function kindLabel(): string {
        return Associations::KINDS[(string)$this->get('kind')]['label'] ?? '';
    }

/**
 * Slug of its kind, for the public filter.
 *
 * @return string
 */
    public function kindSlug(): string {
        return Associations::KINDS[(string)$this->get('kind')]['slug'] ?? '';
    }

/**
 * Whether its seat has a point on the map.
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
 * Link to the directions to its seat in Google Maps (from where the person
 * is), or ''.
 *
 * @return string
 */
    public function directionsUrl(): string {
        return $this->hasPoint() ? sprintf('https://www.google.com/maps/dir/?api=1&destination=%.6F,%.6F', (float)$this->get('latitude'), (float)$this->get('longitude')) : '';
    }

/**
 * Link to its seat in OpenStreetMap, or ''.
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
 * Its site as people read it: without the protocol, "www." and the last "/".
 *
 * @return string
 */
    public function websiteLabel(): string {
        return (string)preg_replace(['#^https?://(www\.)?#i', '#/$#'], '', (string)$this->get('website'));
    }

/**
 * The summary or, without one, the first paragraph of the text.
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
