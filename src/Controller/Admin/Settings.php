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
use App\Core\Tenancy\TenantContext;
use App\Core\Theme\Contrast;
use App\Core\Theme\SiteThemes;
use App\Core\Theme\TenantColors;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Identity and contacts of the tenant (/gestao/freguesia), for its junta admin:
 * name, contacts, opening hours, colours, coat of arms, the style of the site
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
 * Types of the coat of arms.
 *
 * @var array<string, string>
 */
    public const COAT_OF_ARMS_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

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
        $lines = [];
        foreach ($tenant->openingHoursLines() as $line) {
            $lines[] = $line['days'] . ': ' . $line['hours'];
        }
        $cover = self::coverEntity($tenant);
        $this->_imageForm($cover);
        $form = $this->Form->get('Tenant/Settings', ['action' => '/gestao/freguesia', 'data' => [
            'name' => (string)$tenant->name,
            'email' => (string)$tenant->email,
            'phone' => (string)$tenant->phone,
            'address' => (string)$tenant->address,
            'opening_hours' => implode("\n", $lines),
            'municipal_holiday_rule' => self::holidayRule((string)$tenant->municipal_holiday),
            'municipal_holiday_date' => self::holidayDate((string)$tenant->municipal_holiday),
            'primary_color' => (string)$tenant->primary_color,
            'secondary_color' => (string)$tenant->secondary_color,
            'site_theme' => SiteThemes::resolve($tenant->site_theme),
            'image_alt' => (string)$cover->get('image_alt'),
            'image_decorative' => $cover->get('image_decorative') ? 1 : 0,
            'image_focus' => (string)$cover->get('image_focus'),
        ]]);
        $this->_setImageVars($cover, 'o topo da página inicial no estilo «Fotografia»');
        $this->set([
            'flash' => $this->_takeFlash(),
            'color_warnings' => TenantColors::calculate($tenant->primary_color, $tenant->secondary_color)['warnings'],
            'coat_of_arms_error' => null,
            'coat_of_arms_accept' => Uploads::acceptAttribute(self::COAT_OF_ARMS_TYPES),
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
        $coatOfArms = new Uploads('coat_of_arms', self::COAT_OF_ARMS_TYPES, 1, 2 * 1024 * 1024);
        if ($coatOfArms->error() !== null) {
            $this->set('coat_of_arms_error', $coatOfArms->error());
            $form->formError('Veja o problema no brasão.');

            return null;
        }
        foreach (['image_alt', 'image_decorative', 'image_focus', 'remove_image'] as $field) {
            $cover->set($field, self::_scalar($data[$field] ?? null));
        }
        $coverErrors = $this->_imageErrors($cover);
        foreach ($coverErrors as $field => $message) {
            $field === 'form_error' ? $form->formError($message) : $form->fieldError($field, $message);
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
            'opening_hours' => json_encode(self::parseOpeningHours((string)$data['opening_hours']), JSON_UNESCAPED_UNICODE),
            'municipal_holiday' => $municipalHoliday,
            'primary_color' => Contrast::normalize((string)$data['primary_color']),
            'secondary_color' => Contrast::normalize((string)$data['secondary_color']),
            'site_theme' => $siteTheme,
        ];
        foreach (self::COVER_COLUMNS as $column => $name) {
            $values[$column] = $cover->get($name);
        }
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
 * Opening hours typed one period per line ("Segunda a sexta: 9h00–17h00"),
 * as stored (list of days/hours). A line without a colon is kept as days.
 *
 * @param string $text Text of the form.
 * @return array<int, array{days: string, hours: string}>
 */
    public static function parseOpeningHours(string $text): array {
        $lines = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$days, $hours] = array_map('trim', explode(':', $line, 2) + [1 => '']);
            $lines[] = ['days' => $days, 'hours' => $hours];
        }

        return $lines;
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
