<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use Closure;
use LogicException;

/**
 * Sections of the public home page, registered by the modules, each in its
 * fixed place (a slot). The order of the page is the same in every freguesia,
 * by relevance, and no one chooses it: the junta only turns modules on and
 * off (Home/index.tpl).
 *
 * The core never depends on a module: each module registers its section in its
 * own bootstrap (`HomeSections::register()`), with the feature that enables it,
 * its slot, its template and a provider of the view variables, which returns
 * null when there is nothing to show (the page then closes the gap). The
 * provider receives the context of the page: `featured`, the content in the
 * «Destaque» place (FeaturedContent::current(), with its `key`), so the news
 * do not repeat it.
 *
 * Slots, from the top (after the notices, the tasks and the next days):
 * SLOT_MEETING (beside the next days: the next public meeting; its `url`
 * leaves the next days), SLOT_NEWS (beside the «Destaque»), SLOT_ACTIVITY and
 * SLOT_DOCUMENTS (side by side, or alone at full width) and SLOT_GALLERY.
 */
class HomeSections {

/**
 * The next public meeting, beside the next days.
 *
 * @var string
 */
    public const SLOT_MEETING = 'meeting';

/**
 * The latest news, beside the «Destaque».
 *
 * @var string
 */
    public const SLOT_NEWS = 'news';

/**
 * What the junta has done.
 *
 * @var string
 */
    public const SLOT_ACTIVITY = 'activity';

/**
 * Documents and editais.
 *
 * @var string
 */
    public const SLOT_DOCUMENTS = 'documents';

/**
 * The latest album of photos.
 *
 * @var string
 */
    public const SLOT_GALLERY = 'gallery';

/**
 * Every slot, in the order of the page.
 *
 * @var array<int, string>
 */
    public const SLOTS = [self::SLOT_MEETING, self::SLOT_NEWS, self::SLOT_ACTIVITY, self::SLOT_DOCUMENTS, self::SLOT_GALLERY];

/**
 * Registered sections: name => definition.
 *
 * @var array<string, array{feature: string, slot: string, template: string, provider: \Closure}>
 */
    private static array $_sections = [];

/**
 * Registers the section of a module.
 *
 * @param string $name Unique name (e.g. 'news').
 * @param string $feature Feature that enables it.
 * @param string $slot One of SLOTS.
 * @param string $template Absolute path of the Smarty template of the section.
 * @param \Closure $provider fn (array $context): ?array, the view variables of the section, or null to hide it.
 * @return void
 * @throws \LogicException Unknown slot, or a slot already taken by another section.
 */
    public static function register(string $name, string $feature, string $slot, string $template, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::HOME, $name)) {
            return;
        }
        if (!in_array($slot, self::SLOTS, true)) {
            throw new LogicException(sprintf('Unknown home page slot: %s', $slot));
        }
        foreach (self::$_sections as $other => $section) {
            if ($other !== $name && $section['slot'] === $slot) {
                throw new LogicException(sprintf('The home page slot %s is already taken by %s', $slot, $other));
            }
        }
        self::$_sections[$name] = ['feature' => $feature, 'slot' => $slot, 'template' => $template, 'provider' => $provider];
    }

/**
 * The sections to show for the current tenant, by slot (only the slots with
 * something to show).
 *
 * @param array $context Context of the page (`featured`).
 * @return array<string, array{name: string, template: string, vars: array}>
 */
    public static function forCurrentTenant(array $context = []): array {
        $visible = [];
        foreach (self::SLOTS as $slot) {
            foreach (self::$_sections as $name => $section) {
                if ($section['slot'] !== $slot || !Features::enabled($section['feature'])) {
                    continue;
                }
                $vars = ($section['provider'])($context);
                if ($vars !== null) {
                    $visible[$slot] = ['name' => $name, 'template' => $section['template'], 'vars' => $vars];
                }
            }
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
