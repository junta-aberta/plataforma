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
 * A style changes only the header, the menu and the top of the home page
 * (a class site-theme-<key> on the <body> of the layout and, for "photo", the
 * cover photo at the top of the home page). The pages and the sections of the
 * modules are the same in every style, so a new module works in all of them.
 * The colours always come from TenantColors (AA contrast in every style).
 */
class SiteThemes {

/**
 * Style of a freguesia that has not chosen one.
 *
 * @var string
 */
    public const DEFAULT = 'classic';

/**
 * Styles: key => label and description (pt-PT, shown in the management).
 *
 * @var array<string, array{label: string, description: string, cover: bool}>
 */
    public const THEMES = [
        'classic' => [
            'label' => 'Clássico',
            'description' => 'Cabeçalho branco com o brasão e o menu numa faixa na cor principal.',
            'cover' => false,
        ],
        'photo' => [
            'label' => 'Fotografia',
            'description' => 'A fotografia de capa a toda a largura no topo da página inicial, com a pesquisa por cima. Sem fotografia, o topo fica na cor principal.',
            'cover' => true,
        ],
        'colour' => [
            'label' => 'Cabeçalho na cor',
            'description' => 'Cabeçalho na cor principal e o menu na cor secundária.',
            'cover' => false,
        ],
        'sober' => [
            'label' => 'Sóbrio',
            'description' => 'Cabeçalho e menu brancos; a cor fica só nos pormenores.',
            'cover' => false,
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
