<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Controller\Admin\Traits\ManagesImage;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Calendar\Holidays;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\Core\Tenancy\SocialLinks;
use App\Core\Tenancy\TenantContext;
use App\Core\Theme\Contrast;
use App\Core\Theme\SiteThemes;
use App\Core\Theme\TenantColors;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Identity and contacts of the tenant (/gestao/freguesia), for its junta admin:
 * name, contacts, the pages on social networks (SocialLinks), colours, coat of arms, the style of the site
 * (SiteThemes) and the cover photo.
 *
 * The coat of arms is a public file: only PNG, JPEG or WebP (an SVG sent by a
 * user could carry a script that runs on the tenant's site). The cover photo
 * is handled like the images of the news (ManagesImage: description or
 * decorative, point of interest, copies in several widths), through an entity
 * with the image_* names of the trait, mapped to the cover_* columns.
 */
class Settings extends App {

    use ManagesImage;

/**
 * Columns of the cover photo (tenants.cover_*) => names used by ManagesImage.
 *
 * @var array<string, string>
 */
    public const COVER_COLUMNS = [
        'cover_path' => 'image_path',
        'cover_alt' => 'image_alt',
        'cover_decorative' => 'image_decorative',
        'cover_focus_x' => 'image_focus_x',
        'cover_focus_y' => 'image_focus_y',
        'cover_width' => 'image_width',
        'cover_height' => 'image_height',
    ];

/**
 * Only the junta admin.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        if ($this->getAuthUser() !== null) {
            $this->_requireJuntaAdmin();
        }

        return $result;
    }

/**
 * The form of the tenant's data.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Dados da freguesia');
        $tenant = TenantContext::current();
        $cover = self::coverEntity($tenant);
        $this->_imageForm($cover);
        $socialValues = [];
        foreach (SocialLinks::values($tenant->social_links) as $network => $url) {
            $socialValues['social_' . $network] = $url;
        }
        $form = $this->Form->get('Tenant/Settings', ['action' => '/gestao/freguesia', 'data' => $socialValues + [
            'name' => (string)$tenant->name,
            'email' => (string)$tenant->email,
            'phone' => (string)$tenant->phone,
            'address' => (string)$tenant->address,
            'municipal_holiday_rule' => self::holidayRule((string)$tenant->municipal_holiday),
            'municipal_holiday_date' => self::holidayDate((string)$tenant->municipal_holiday),
            'primary_color' => (string)$tenant->primary_color,
            'secondary_color' => (string)$tenant->secondary_color,
            'site_theme' => SiteThemes::resolve($tenant->site_theme),
            'image_alt' => (string)$cover->get('image_alt'),
            'image_decorative' => $cover->get('image_decorative') ? 1 : 0,
            'image_focus' => (string)$cover->get('image_focus'),
            'cover_caption' => (string)$tenant->cover_caption,
        ]]);
        $this->_setImageVars($cover, 'o topo da página inicial');
        $form->currentUpload('coat_of_arms', ['image' => (string)$tenant->coat_of_arms_path, 'alt' => 'Brasão atual']);
        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color);
        $this->set([
            'flash' => $this->_takeFlash(),
            'color_warnings' => $colors['warnings'],
            'color_scales' => TenantColors::scales($colors['variables']),
            'site_themes' => SiteThemes::THEMES,
            'current_theme' => SiteThemes::resolve($tenant->site_theme),
            'image_legend' => 'Fotografia de capa',
        ]);
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        // A form without the style (it is always sent by the radio buttons) keeps the current one.
        $siteTheme = (string)($data['site_theme'] ?? '') ?: SiteThemes::resolve($tenant->site_theme);
        $this->set('current_theme', SiteThemes::resolve($siteTheme));
        if (!SiteThemes::isValid($siteTheme)) {
            $form->formError('Escolha um estilo do site.');

            return null;
        }
        foreach (['primary_color', 'secondary_color'] as $field) {
            if (!Contrast::isValid((string)$data[$field])) {
                $form->fieldError($field, 'Escolha uma cor.');

                return null;
            }
        }
        $municipalHoliday = self::municipalHoliday((string)($data['municipal_holiday_rule'] ?? ''), (string)($data['municipal_holiday_date'] ?? ''));
        if ($municipalHoliday === false) {
            $form->fieldError('municipal_holiday_date', 'Escreva o dia e o mês, por exemplo 24/06.');

            return null;
        }
        $socialLinks = [];
        foreach (array_keys(SocialLinks::NETWORKS) as $network) {
            $url = SocialLinks::normalize($network, (string)($data['social_' . $network] ?? ''));
            if ($url === false) {
                $form->fieldError('social_' . $network, 'Escreva o endereço da página da freguesia no ' . SocialLinks::NETWORKS[$network]['label'] . ', começado por https://.');

                return null;
            }
            if ($url !== null) {
                $socialLinks[$network] = $url;
            }
        }
        $coatOfArms = Uploads::fromForm($form, 'coat_of_arms', Uploads::IMAGES, 1, 2 * 1024 * 1024);
        if ($coatOfArms->error() !== null) {
            $form->fieldError('coat_of_arms', (string)$coatOfArms->error());

            return null;
        }
        foreach (['image_alt', 'image_decorative', 'image_focus', 'remove_image'] as $field) {
            $cover->set($field, self::_scalar($data[$field] ?? null));
        }
        $coverErrors = $this->_imageErrors($cover, $form);
        foreach ($coverErrors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($coverErrors !== []) {
            return null;
        }
        $this->_imageBeforeSave($cover, 'cover');

        $values = [
            'name' => trim((string)$data['name']),
            'email' => trim((string)$data['email']) ?: null,
            'phone' => trim((string)$data['phone']) ?: null,
            'address' => trim((string)$data['address']) ?: null,
            'social_links' => $socialLinks !== [] ? json_encode($socialLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'municipal_holiday' => $municipalHoliday,
            'primary_color' => Contrast::normalize((string)$data['primary_color']),
            'secondary_color' => Contrast::normalize((string)$data['secondary_color']),
            'site_theme' => $siteTheme,
        ];
        foreach (self::COVER_COLUMNS as $column => $name) {
            $values[$column] = $cover->get($name);
        }
        // The caption goes with the photo: none without one.
        $values['cover_caption'] = $values['cover_path'] ? (trim((string)($data['cover_caption'] ?? '')) ?: null) : null;
        if ($coatOfArms->count() > 0) {
            $values['coat_of_arms_path'] = (string)$coatOfArms->storePublic('coat_of_arms')[0]->path;
        }
        // The tenants table is global: only the row of the current tenant.
        TableRegistry::get('Tenancy.Tenants')->updateAll($values, ['id' => TenantContext::id()]);
        $this->_imageAfterSave();
        AuditLogger::event('tenant.settings_changed', Actor::user($this->getAuthUser()), TenantContext::id(), 'Tenant data changed', [
            'fields' => array_keys($values),
        ]);
        $this->_putFlash('Dados da freguesia guardados.');

        return $this->_redirectTo('/gestao/freguesia');
    }

/**
 * The cover photo of a tenant as an entity with the names of ManagesImage.
 *
 * @param \Nata\ORM\Entity $tenant Tenant.
 * @return \Nata\ORM\Entity
 */
    public static function coverEntity(Entity $tenant): Entity {
        $properties = [];
        foreach (self::COVER_COLUMNS as $column => $name) {
            $properties[$name] = $tenant->get($column);
        }

        return new Entity($properties);
    }

/**
 * A form value as a scalar (a single checkbox may come as a list).
 *
 * @param mixed $value Value.
 * @return mixed
 */
    private static function _scalar(mixed $value): mixed {
        return is_array($value) ? ($value === [] ? null : reset($value)) : $value;
    }

/**
 * Rule of the municipal holiday from the form: null (none), "MM-DD" (a fixed
 * date typed as dd/mm) or a key of Holidays::MOVABLE_MUNICIPAL; false for a
 * fixed date that is not a valid day and month.
 *
 * @param string $rule Choice of the form ('', 'fixed' or a movable rule).
 * @param string $date Day and month (dd/mm) for 'fixed'.
 * @return string|false|null
 */
    public static function municipalHoliday(string $rule, string $date): string|false|null {
        if ($rule === '') {
            return null;
        }
        if (isset(Holidays::MOVABLE_MUNICIPAL[$rule])) {
            return $rule;
        }
        if ($rule !== 'fixed' || !preg_match('/^\s*(\d{1,2})\s*[\/.-]\s*(\d{1,2})\s*$/', $date, $match)) {
            return false;
        }
        $stored = sprintf('%02d-%02d', (int)$match[2], (int)$match[1]);

        return Holidays::isValidRule($stored) ? $stored : false;
    }

/**
 * Choice of the form for a stored rule.
 *
 * @param string $stored tenants.municipal_holiday.
 * @return string
 */
    public static function holidayRule(string $stored): string {
        if ($stored === '') {
            return '';
        }

        return isset(Holidays::MOVABLE_MUNICIPAL[$stored]) ? $stored : 'fixed';
    }

/**
 * Day and month (dd/mm) of a stored fixed rule, else ''.
 *
 * @param string $stored tenants.municipal_holiday.
 * @return string
 */
    public static function holidayDate(string $stored): string {
        return preg_match('/^(\d{2})-(\d{2})$/', $stored, $match) ? $match[2] . '/' . $match[1] : '';
    }

}
