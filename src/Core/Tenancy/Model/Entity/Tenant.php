<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Model\Entity;

use Nata\ORM\Entity;

/**
 * A freguesia (tenant).
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $domain
 * @property string|null $concelho
 * @property string|null $distrito
 * @property string|null $coat_of_arms_path Path relative to public/ (e.g. tenants/1/coat_of_arms/<uuid>.svg).
 * @property string $primary_color #rrggbb
 * @property string $secondary_color #rrggbb
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|array|null $opening_hours JSON: [{"days": "...", "hours": "..."}]
 * @property bool $active
 */
class Tenant extends Entity {

/**
 * Lines of the opening hours.
 *
 * @return array<int, array{days: string, hours: string}>
 */
    public function openingHoursLines(): array {
        $openingHours = $this->get('opening_hours');
        if (is_string($openingHours)) {
            $openingHours = json_decode($openingHours, true);
        }
        if (!is_array($openingHours)) {
            return [];
        }

        $lines = [];
        foreach ($openingHours as $line) {
            if (is_array($line) && isset($line['days'], $line['hours'])) {
                $lines[] = ['days' => (string)$line['days'], 'hours' => (string)$line['hours']];
            }
        }

        return $lines;
    }

}
