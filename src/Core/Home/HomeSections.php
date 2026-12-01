<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Features;
use Closure;

/**
 * Sections of the public home page, registered by the modules.
 *
 * The core never depends on a module: each module registers its section in its
 * own bootstrap (`HomeSections::register()`), with the feature that enables it,
 * a provider of the view variables and its template. The home page shows the
 * sections of the enabled features, by position, and leaves out those whose
 * provider returns null (nothing to show).
 */
class HomeSections {

/**
 * Registered sections: name => definition.
 *
 * @var array<string, array{feature: string, position: int, template: string, provider: \Closure}>
 */
    private static array $_sections = [];

/**
 * Registers the section of a module.
 *
 * @param string $name Unique name (e.g. 'news').
 * @param string $feature Feature that enables it.
 * @param int $position Order on the page (lower first).
 * @param string $template Absolute path of the Smarty template of the section.
 * @param \Closure $provider Returns the view variables of the section, or null to hide it.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, string $template, Closure $provider): void {
        self::$_sections[$name] = [
            'feature' => $feature,
            'position' => $position,
            'template' => $template,
            'provider' => $provider,
        ];
    }

/**
 * Sections to show for the current tenant, in order, with their variables.
 *
 * @return array<int, array{name: string, template: string, vars: array}>
 */
    public static function forCurrentTenant(): array {
        $sections = self::$_sections;
        uasort($sections, fn (array $first, array $second) => $first['position'] <=> $second['position']);

        $visible = [];
        foreach ($sections as $name => $section) {
            if (!Features::enabled($section['feature'])) {
                continue;
            }
            $vars = ($section['provider'])();
            if ($vars === null) {
                continue;
            }
            $visible[] = ['name' => $name, 'template' => $section['template'], 'vars' => $vars];
        }

        return $visible;
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_sections = [];
    }

}
