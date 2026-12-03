<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Account;

use App\Core\Features\Features;

/**
 * What a resident with an account finds in the "Balcão digital"
 * (/balcao): their requests and other personal pages of the modules.
 *
 * The core never depends on a module: each module registers its links in its
 * own bootstrap (`AccountLinks::register()`). The page shows those of the
 * enabled features, by position.
 */
class AccountLinks {

/**
 * Registered links: name => definition.
 *
 * @var array<string, array{feature: string, position: int, label: string, description: string, url: string}>
 */
    private static array $_links = [];

/**
 * Registers a link of a module.
 *
 * @param string $name Unique name (e.g. 'services.requests').
 * @param string $feature Feature that enables it.
 * @param int $position Order on the page (lower first).
 * @param string $label Label (pt-PT).
 * @param string $description One short sentence (pt-PT).
 * @param string $url Local path.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, string $label, string $description, string $url): void {
        self::$_links[$name] = ['feature' => $feature, 'position' => $position, 'label' => $label, 'description' => $description, 'url' => $url];
    }

/**
 * Links of the enabled features of the current tenant, in order.
 *
 * @return array<int, array{label: string, description: string, url: string}>
 */
    public static function forCurrentTenant(): array {
        $links = self::$_links;
        uasort($links, fn (array $first, array $second) => $first['position'] <=> $second['position']);

        $visible = [];
        foreach ($links as $link) {
            if (Features::enabled($link['feature'])) {
                $visible[] = ['label' => $link['label'], 'description' => $link['description'], 'url' => $link['url']];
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
        self::$_links = [];
    }

}
