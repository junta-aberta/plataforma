<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Model\Entity;

use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\SocialLinks;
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
 * @property string $site_theme Style of the public site (App\Core\Theme\SiteThemes).
 * @property string|null $cover_path Cover photo (path relative to public/), with cover_alt,
 *   cover_caption (optional, shown over the photo; the alt never is), cover_decorative, cover_focus_x, cover_focus_y, cover_width and cover_height.
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|array|null $social_links Pages on social networks (App\Core\Tenancy\SocialLinks), JSON.
 * @property string|array|null $opening_hours The week (App\Core\Hours\OpeningHours), JSON.
 * @property string|null $opening_hours_note
 * @property bool $active
 */
class Tenant extends Entity {

/**
 * The opening hours of the junta.
 *
 * @return \App\Core\Hours\OpeningHours
 */
    public function openingHours(): OpeningHours {
        return new OpeningHours(OpeningHours::JUNTA, $this->get('opening_hours'), $this->get('opening_hours_note'));
    }

/**
 * The pages of the freguesia on social networks.
 *
 * @return array<int, array{network: string, label: string, url: string}>
 */
    public function socialLinks(): array {
        return SocialLinks::links($this->get('social_links'));
    }

/**
 * The concelho under the name of the freguesia in the header and the footer:
 * none when the name already says it («Freguesia de Guimarães», concelho
 * Guimarães), where the second line would only repeat the first.
 *
 * @return string|null
 */
    public function brandConcelho(): ?string {
        $concelho = trim((string)$this->get('concelho'));
        if ($concelho === '' || preg_match('/(^|\P{L})' . preg_quote($concelho, '/') . '(\P{L}|$)/iu', (string)$this->get('name')) === 1) {
            return null;
        }

        return $concelho;
    }

/**
 * The address in two lines, for the footer: the street and, when it has
 * one, the postal code with the place («Largo da Junta, 1» and «0000-000
 * Vale Exemplo»); an address without a postal code stays on the first line.
 *
 * @return array{street: string, place: string}|null Null without an address.
 */
    public function addressLines(): ?array {
        $address = trim((string)$this->get('address'));
        if ($address === '') {
            return null;
        }
        if (preg_match('/^(.+?)[,\s]+(\d{4}-\d{3}\b.*)$/u', $address, $matches) === 1) {
            return ['street' => trim($matches[1], " ,"), 'place' => trim($matches[2])];
        }

        return ['street' => $address, 'place' => ''];
    }

}
