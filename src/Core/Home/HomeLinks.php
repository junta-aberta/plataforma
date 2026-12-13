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

/**
 * «Encontre também», at the end of the home page (Home/_links.tpl): the
 * other parts of the site that have no section of their own on the page
 * (useful contacts, meetings, the freguesia, outages, the cemetery, open
 * applications...), as compact links. When the page has little else (fewer
 * than two content sections) it becomes «Conheça a junta», with large cards
 * and their descriptions.
 *
 * The core never depends on a module: each module registers its links in its
 * own bootstrap (`HomeLinks::register()`), with a provider that returns a
 * list (empty when there is nothing to offer) of `label`, `description` and
 * `url`.
 */
class HomeLinks {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the links of a module.
 *
 * @param string $name Unique name (e.g. 'cemetery').
 * @param string $feature Feature that enables them.
 * @param int $position Order (lower first).
 * @param \Closure $provider fn (): array, the links.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::HOME_LINKS, $name)) {
            return;
        }
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * A link of a fixed page (a helper for the bootstraps).
 *
 * @param string $label Label.
 * @param string $description One sentence.
 * @param string $url Address.
 * @return \Closure fn (): array, the one link.
 */
    public static function page(string $label, string $description, string $url): Closure {
        return fn (): array => [['label' => $label, 'description' => $description, 'url' => $url]];
    }

/**
 * The links of the current tenant, in order.
 *
 * @return array<int, array{label: string, description: string, url: string}>
 */
    public static function forCurrentTenant(): array {
        $providers = self::$_providers;
        uasort($providers, fn (array $first, array $second) => $first['position'] <=> $second['position']);
        $links = [];
        foreach ($providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach (($definition['provider'])() as $link) {
                $links[] = ['label' => (string)$link['label'], 'description' => (string)($link['description'] ?? ''), 'url' => (string)$link['url']];
            }
        }

        return $links;
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
