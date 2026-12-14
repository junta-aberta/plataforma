<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Theme;

/**
 * Styles of the public site of a freguesia (tenants.site_theme), chosen by its
 * junta admin. The same list for every freguesia: never a style for one.
 *
 * A style changes only the colours of the header and the menu (a class site-theme-<key> on
 * the <body> of the layout). The home page, with the cover photo of the
 * freguesia at the top, and the sections of the modules are the same in every
 * style, so a new module works in all of them.
 * The colours always come from TenantColors (AA contrast in every style).
 */
class SiteThemes {

/**
 * Style of a freguesia that has not chosen one.
 *
 * @var string
 */
    public const DEFAULT = 'light';

/**
 * Styles: key => label and description (pt-PT, shown in the management).
 * The two versions of the Ágora header: a general bar on top (search and
 * account) and the main bar with the coat of arms and the menu.
 *
 * @var array<string, array{label: string, description: string}>
 */
    public const THEMES = [
        'light' => [
            'label' => 'Claro',
            'description' => 'Barra de topo cinzenta; o brasão e o menu sobre branco, com a cor só nos pormenores.',
        ],
        'dark' => [
            'label' => 'Escuro',
            'description' => 'Barra de topo num tom escuro da cor principal; o brasão e o menu sobre a cor principal.',
        ],
    ];

/**
 * Whether a key is a style.
 *
 * @param string|null $theme Key.
 * @return bool
 */
    public static function isValid(?string $theme): bool {
        return $theme !== null && isset(self::THEMES[$theme]);
    }

/**
 * The style to use: the key when valid, else the default.
 *
 * @param string|null $theme Key (e.g. tenants.site_theme).
 * @return string
 */
    public static function resolve(?string $theme): string {
        return self::isValid($theme) ? (string)$theme : self::DEFAULT;
    }

/**
 * Labels of the styles (for the form).
 *
 * @return array<string, string>
 */
    public static function options(): array {
        return array_map(fn (array $theme) => $theme['label'], self::THEMES);
    }

}
