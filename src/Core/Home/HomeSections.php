<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Features;
use Closure;
use LogicException;

/**
 * Sections of the public home page, registered by the modules.
 *
 * The core never depends on a module: each module registers its section in its
 * own bootstrap (`HomeSections::register()`), with the feature that enables it,
 * a provider of the view variables, its template and the region of the page it
 * goes in. The home page shows the sections of the enabled features, by
 * position, and leaves out those whose provider returns null (nothing to show).
 *
 * Regions, from the top: REGION_ALERT (full width, above the tasks: urgent
 * notices), REGION_WIDE (full width, below the tasks: highlights), REGION_MAIN
 * (the main column) and REGION_ASIDE (the side column: useful contacts).
 */
class HomeSections {

/**
 * Region above the main tasks (urgent information).
 *
 * @var string
 */
    public const REGION_ALERT = 'alert';

/**
 * Full-width region below the main tasks.
 *
 * @var string
 */
    public const REGION_WIDE = 'wide';

/**
 * Main column.
 *
 * @var string
 */
    public const REGION_MAIN = 'main';

/**
 * Side column.
 *
 * @var string
 */
    public const REGION_ASIDE = 'aside';

/**
 * Registered sections: name => definition.
 *
 * @var array<string, array{feature: string, position: int, template: string, provider: \Closure, region: string}>
 */
    private static array $_sections = [];

/**
 * Registers the section of a module.
 *
 * @param string $name Unique name (e.g. 'news').
 * @param string $feature Feature that enables it.
 * @param int $position Order in its region (lower first).
 * @param string $template Absolute path of the Smarty template of the section.
 * @param \Closure $provider Returns the view variables of the section, or null to hide it.
 * @param string $region One of the REGION_* constants.
 * @return void
 * @throws \LogicException Unknown region.
 */
    public static function register(string $name, string $feature, int $position, string $template, Closure $provider, string $region = self::REGION_MAIN): void {
        if (!in_array($region, [self::REGION_ALERT, self::REGION_WIDE, self::REGION_MAIN, self::REGION_ASIDE], true)) {
            throw new LogicException(sprintf('Unknown home page region: %s', $region));
        }
        self::$_sections[$name] = [
            'feature' => $feature,
            'position' => $position,
            'template' => $template,
            'provider' => $provider,
            'region' => $region,
        ];
    }

/**
 * Sections to show for the current tenant, in order, with their variables.
 *
 * @return array<int, array{name: string, region: string, template: string, vars: array}>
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
            $visible[] = ['name' => $name, 'region' => $section['region'], 'template' => $section['template'], 'vars' => $vars];
        }

        return $visible;
    }

/**
 * Sections to show for the current tenant, by region (every region present,
 * possibly empty).
 *
 * @return array<string, array<int, array{name: string, region: string, template: string, vars: array}>>
 */
    public static function byRegionForCurrentTenant(): array {
        $regions = [self::REGION_ALERT => [], self::REGION_WIDE => [], self::REGION_MAIN => [], self::REGION_ASIDE => []];
        foreach (self::forCurrentTenant() as $section) {
            $regions[$section['region']][] = $section;
        }

        return $regions;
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
