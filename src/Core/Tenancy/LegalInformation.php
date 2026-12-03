<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

/**
 * Values of the legal information of a tenant (columns of tenants: the
 * accessibility statement, the privacy policy, the complaints book).
 */
class LegalInformation {

/**
 * Accessibility statuses (conformance with the Decreto-Lei n.º 83/2018,
 * WCAG 2.1 AA): stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const ACCESSIBILITY_STATUSES = [
        'full' => 'Plenamente conforme',
        'partial' => 'Parcialmente conforme',
        'none' => 'Não conforme',
    ];

/**
 * Whether a link to the complaints book is acceptable: a full https address.
 *
 * @param string $url Link.
 * @return bool
 */
    public static function isValidComplaintsBookUrl(string $url): bool {
        return preg_match('#^https://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

}
