<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Features;

use Nata\Core\Configure;

/**
 * Where each module may appear on the public site (config/surfaces.php,
 * Features.surfaces): the main blocks of the home page, «Encontre também»,
 * the bar «agora», the notices of the next days, the menu and the search.
 *
 * The registries of those places (HomeSections, HomeTasks, FeaturedContent,
 * UpcomingDays, HomeLinks, NowBar, NoticeStrip, PublicMenu, SearchProviders)
 * ask admit() before keeping a registration: one on a surface its feature
 * does not list is dropped and remembered (refused(), which SurfacesTest
 * wants empty). The platform decides it, the same for every freguesia.
 */
class Surfaces {

/**
 * The main blocks of the home page.
 *
 * @var string
 */
    public const HOME = 'home';

/**
 * «Encontre também», at the end of the home page.
 *
 * @var string
 */
    public const HOME_LINKS = 'home_links';

/**
 * The bar «agora», on every public page.
 *
 * @var string
 */
    public const NOW = 'now';

/**
 * The notices of the next days, at the top of the home page.
 *
 * @var string
 */
    public const ALERTS = 'alerts';

/**
 * The public menu.
 *
 * @var string
 */
    public const MENU = 'menu';

/**
 * The search of the site.
 *
 * @var string
 */
    public const SEARCH = 'search';

/**
 * The surfaces, as written for people.
 *
 * @var array<string, string>
 */
    public const LABELS = [
        self::HOME => 'Página inicial',
        self::HOME_LINKS => '«Encontre também»',
        self::NOW => 'Barra «agora»',
        self::ALERTS => 'Avisos dos próximos dias',
        self::MENU => 'Menu',
        self::SEARCH => 'Pesquisa',
    ];

/**
 * Registrations refused: "<feature> <surface> <name>".
 *
 * @var array<int, string>
 */
    private static array $_refused = [];

/**
 * Whether a feature may appear on a surface.
 *
 * @param string $feature Feature.
 * @param string $surface One of LABELS.
 * @return bool
 */
    public static function allows(string $feature, string $surface): bool {
        return in_array($surface, (array)(Configure::read('Features.surfaces.' . $feature) ?? []), true);
    }

/**
 * Whether a registry keeps a registration; a refused one is remembered.
 *
 * @param string $feature Feature of the registration.
 * @param string $surface Surface of the registry.
 * @param string $name Name of the registration (for refused()).
 * @return bool
 */
    public static function admit(string $feature, string $surface, string $name): bool {
        if (self::allows($feature, $surface)) {
            return true;
        }
        self::$_refused[] = sprintf('%s %s %s', $feature, $surface, $name);

        return false;
    }

/**
 * The registrations refused since the start.
 *
 * @return array<int, string>
 */
    public static function refused(): array {
        return self::$_refused;
    }

/**
 * The features that may appear on a surface, in the order of the table.
 *
 * @param string $surface Surface.
 * @return array<int, string>
 */
    public static function features(string $surface): array {
        $features = [];
        foreach ((array)Configure::read('Features.surfaces') as $feature => $surfaces) {
            if (in_array($surface, (array)$surfaces, true)) {
                $features[] = (string)$feature;
            }
        }

        return $features;
    }

}
