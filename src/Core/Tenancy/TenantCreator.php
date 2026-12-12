<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Audit\AuditLogger;
use App\Core\Calendar\Holidays;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Features\Features;
use App\Core\Hours\OpeningHours;
use App\Core\Files\FileStorage;
use App\Core\Files\ResponsiveImages;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Theme\Contrast;
use App\Core\Theme\SiteThemes;
use App\Core\Theme\TenantColors;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;

/**
 * Creation of a freguesia (global administration, recorded in the audit_log).
 */
class TenantCreator {

/**
 * Creates the freguesia and enables the given features.
 *
 * @param array $data slug, name, domain and, optionally, concelho, distrito,
 *   concelho_code (INE code, 4 digits), municipal_holiday, primary_color, secondary_color, site_theme, email, phone, address, opening_hours (the week: ISO weekday => ranges, App\Core\Hours\OpeningHours), opening_hours_note.
 * @param array<int, string> $features Features to enable.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who creates it.
 * @return array{tenant: \App\Core\Tenancy\Model\Entity\Tenant, warnings: array<int, string>}
 *   warnings: contrast adjustments of the colours (to show to whoever created it).
 * @throws \InvalidArgumentException Invalid data, or slug/domain already in use (pt-PT message, shown to the operator).
 */
    public static function create(array $data, array $features, GlobalAuthorization $authorization): array {
        $data = self::validate($data);
        $tenants = TableRegistry::get('Tenancy.Tenants');
        if ($tenants->exists(['Tenants.slug' => $data['slug']]) || $tenants->exists(['Tenants.domain' => $data['domain']])) {
            throw new InvalidArgumentException(sprintf('Já existe uma freguesia com o slug "%s" ou o domínio "%s".', $data['slug'], $data['domain']));
        }

        // JSON columns: the array is encoded by the ORM (a string would be encoded again).
        if (isset($data['opening_hours']) && is_array($data['opening_hours'])) {
            $data['opening_hours'] = OpeningHours::normalizeWeek($data['opening_hours']);
        }
        $tenant = $tenants->save($data + ['active' => 1]);
        // Read again: the saved entity lacks the default values of the database (the colours).
        $tenant = $tenants->get($tenant->id);

        $auditId = AuditLogger::record('tenancy.tenant_created', $authorization, 'Tenant created: ' . $data['slug'], (int)$tenant->id);
        AuditLogger::finish($auditId, ['insert tenants']);

        TenantRunner::run($tenant, function () use ($features) {
            foreach ($features as $feature) {
                Features::set($feature, true);
            }
        });

        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color);

        return ['tenant' => $tenant, 'warnings' => $colors['warnings']];
    }

/**
 * Rewrites the data and the features of an existing demonstration freguesia,
 * after DemoReset::wipe() (same id, so the slug and the links stay).
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Demonstration freguesia.
 * @param array $data Same data as create() (the slug must be the same).
 * @param array<int, string> $features Features to enable.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who asks.
 * @return array{tenant: \App\Core\Tenancy\Model\Entity\Tenant, warnings: array<int, string>}
 * @throws \InvalidArgumentException Invalid data, not a demonstration, another slug, or a domain in use by another freguesia.
 */
    public static function replaceDemo(Tenant $tenant, array $data, array $features, GlobalAuthorization $authorization): array {
        if (!$tenant->demo) {
            throw new InvalidArgumentException(sprintf('A freguesia "%s" não é de demonstração: não pode ser reposta.', $tenant->slug));
        }
        $data = self::validate($data);
        if ($data['slug'] !== $tenant->slug) {
            throw new InvalidArgumentException('O slug do seed não é o da freguesia a repor.');
        }
        $tenants = TableRegistry::get('Tenancy.Tenants');
        if ($tenants->exists(['Tenants.domain' => $data['domain'], 'Tenants.id !=' => $tenant->id])) {
            throw new InvalidArgumentException(sprintf('O domínio "%s" já é de outra freguesia.', $data['domain']));
        }
        if (isset($data['opening_hours']) && is_array($data['opening_hours'])) {
            $data['opening_hours'] = OpeningHours::normalizeWeek($data['opening_hours']);
        }
        // The coat of arms and the cover photo are sent again by the seed (the old files are deleted after the commit).
        $reset = ['id' => $tenant->id, 'coat_of_arms_path' => null, 'site_theme' => SiteThemes::DEFAULT, 'opening_hours' => null, 'opening_hours_note' => null];
        foreach (['cover_path', 'cover_alt', 'cover_caption', 'cover_width', 'cover_height'] as $column) {
            $reset[$column] = null;
        }
        $reset += ['cover_decorative' => 0, 'cover_focus_x' => 50, 'cover_focus_y' => 50];
        $tenants->save(['id' => $tenant->id] + array_merge($reset, $data) + ['active' => 1, 'demo' => 1]);
        $tenant = $tenants->get($tenant->id);

        $auditId = AuditLogger::record('tenancy.demo_replaced', $authorization, 'Demonstration recreated: ' . $data['slug'], (int)$tenant->id);
        AuditLogger::finish($auditId, ['update tenants']);

        TenantRunner::run($tenant, function () use ($features) {
            foreach ($features as $feature) {
                Features::set($feature, true);
            }
        });

        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color);

        return ['tenant' => $tenant, 'warnings' => $colors['warnings']];
    }

/**
 * Validates and normalizes the data of a freguesia.
 *
 * @param array $data Data.
 * @return array Normalized data.
 * @throws \InvalidArgumentException Invalid data (pt-PT message, shown to the operator).
 */
    public static function validate(array $data): array {
        foreach (['slug', 'name', 'domain'] as $requiredField) {
            if (trim((string)($data[$requiredField] ?? '')) === '') {
                throw new InvalidArgumentException(sprintf('Falta o campo "%s".', $requiredField));
            }
        }

        $data['slug'] = strtolower(trim((string)$data['slug']));
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $data['slug'])) {
            throw new InvalidArgumentException('O slug só pode ter letras minúsculas, algarismos e hífenes.');
        }

        $data['domain'] = strtolower(trim((string)$data['domain']));
        if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $data['domain'])) {
            throw new InvalidArgumentException(sprintf('Domínio inválido: %s', $data['domain']));
        }

        foreach (['primary_color', 'secondary_color'] as $colorField) {
            if (isset($data[$colorField])) {
                if (!Contrast::isValid((string)$data[$colorField])) {
                    throw new InvalidArgumentException(sprintf('Cor inválida em %s: %s', $colorField, $data[$colorField]));
                }
                $data[$colorField] = Contrast::normalize((string)$data[$colorField]);
            }
        }

        if (isset($data['concelho_code']) && $data['concelho_code'] !== '' && $data['concelho_code'] !== null) {
            if (!preg_match('/^\d{4}$/', (string)$data['concelho_code'])) {
                throw new InvalidArgumentException(sprintf('Código do concelho inválido: %s (são os 4 algarismos do código INE, por exemplo 0308).', $data['concelho_code']));
            }
        } else {
            unset($data['concelho_code']);
        }
        if (isset($data['municipal_holiday']) && $data['municipal_holiday'] !== '' && $data['municipal_holiday'] !== null) {
            if (!Holidays::isValidRule((string)$data['municipal_holiday'])) {
                throw new InvalidArgumentException(sprintf('Feriado municipal inválido: %s (MM-DD, %s).', $data['municipal_holiday'], implode(', ', array_keys(Holidays::MOVABLE_MUNICIPAL))));
            }
        } else {
            unset($data['municipal_holiday']);
        }

        if (isset($data['site_theme']) && !SiteThemes::isValid((string)$data['site_theme'])) {
            throw new InvalidArgumentException(sprintf('Estilo do site inválido: %s (%s).', $data['site_theme'], implode(', ', array_keys(SiteThemes::THEMES))));
        }

        // Legal information (also edited by the junta in /gestao/informacao).
        if (isset($data['accessibility_status']) && !isset(LegalInformation::ACCESSIBILITY_STATUSES[$data['accessibility_status']])) {
            throw new InvalidArgumentException(sprintf('Estado de acessibilidade inválido: %s', $data['accessibility_status']));
        }
        if (!empty($data['complaints_book_url']) && !LegalInformation::isValidComplaintsBookUrl((string)$data['complaints_book_url'])) {
            throw new InvalidArgumentException(sprintf('Endereço do livro de reclamações inválido: %s', $data['complaints_book_url']));
        }

        return array_intersect_key($data, array_flip([
            'slug', 'name', 'domain', 'concelho', 'distrito', 'concelho_code', 'municipal_holiday', 'primary_color', 'secondary_color', 'site_theme',
            'email', 'phone', 'address', 'opening_hours', 'opening_hours_note', 'active', 'demo',
            'complaints_book_url', 'accessibility_status', 'accessibility_evaluated_on', 'accessibility_evaluations', 'accessibility_seal', 'accessibility_evidence', 'accessibility_issues',
            'privacy_dpo_name', 'privacy_dpo_email', 'privacy_notes',
        ]));
    }

/**
 * Stores the coat of arms (public file of the freguesia) and updates
 * tenants.coat_of_arms_path.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $sourceFile Path of the coat of arms SVG/PNG.
 * @return string Path relative to public/.
 */
    public static function setCoatOfArms(Tenant $tenant, string $sourceFile): string {
        $storedFile = TenantRunner::run($tenant, fn () => FileStorage::storePublic($sourceFile, basename($sourceFile), 'coat_of_arms'));
        TableRegistry::get('Tenancy.Tenants')->updateAll(['coat_of_arms_path' => $storedFile->path], ['id' => $tenant->id]);
        $tenant->set('coat_of_arms_path', $storedFile->path);

        return (string)$storedFile->path;
    }

/**
 * Stores the cover photo (public file of the freguesia, with its copies in
 * several widths) and updates tenants.cover_*.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia.
 * @param string $sourceFile Path of the photo (JPEG, PNG or WebP).
 * @param string|null $alt Description (null: decorative).
 * @param int $focusX Point of interest, percent from the left.
 * @param int $focusY Point of interest, percent from the top.
 * @return string Path relative to public/.
 */
    public static function setCover(Tenant $tenant, string $sourceFile, ?string $alt, int $focusX = 50, int $focusY = 50): string {
        $storedFile = TenantRunner::run($tenant, fn () => FileStorage::storePublic($sourceFile, basename($sourceFile), 'cover'));
        $size = ResponsiveImages::generate((string)$storedFile->path);
        $values = [
            'cover_path' => (string)$storedFile->path,
            'cover_alt' => $alt !== null && trim($alt) !== '' ? trim($alt) : null,
            'cover_decorative' => $alt !== null && trim($alt) !== '' ? 0 : 1,
            'cover_focus_x' => max(0, min(100, $focusX)),
            'cover_focus_y' => max(0, min(100, $focusY)),
            'cover_width' => $size['width'] ?? null,
            'cover_height' => $size['height'] ?? null,
        ];
        TableRegistry::get('Tenancy.Tenants')->updateAll($values, ['id' => $tenant->id]);
        foreach ($values as $column => $value) {
            $tenant->set($column, $value);
        }

        return (string)$storedFile->path;
    }

}
