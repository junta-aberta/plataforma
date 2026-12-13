<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use App\Core\Features\Features;
use Closure;

/**
 * Links that one module offers to the pages of others, by purpose (e.g.
 * 'burn.request': where to ask the junta to register a burn), so a page can
 * link to what another module does without knowing it.
 *
 * The core never depends on a module: the module that does the action
 * registers a provider in its bootstrap (`ActionLinks::register()`), which
 * returns `label` and `url` (a path) when the action is available in the
 * current tenant, or null. Only the providers of the enabled features run.
 */
class ActionLinks {

/**
 * Registered providers: purpose => definition.
 *
 * @var array<string, array{feature: string, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a purpose.
 *
 * @param string $purpose Purpose (e.g. 'burn.request').
 * @param string $feature Feature that enables it.
 * @param \Closure $provider fn (): ?array, the link or null.
 * @return void
 */
    public static function register(string $purpose, string $feature, Closure $provider): void {
        self::$_providers[$purpose] = ['feature' => $feature, 'provider' => $provider];
    }

/**
 * The link of a purpose in the current tenant, or null.
 *
 * @param string $purpose Purpose.
 * @return array{label: string, url: string}|null
 */
    public static function get(string $purpose): ?array {
        $definition = self::$_providers[$purpose] ?? null;
        if ($definition === null || !Features::enabled($definition['feature'])) {
            return null;
        }
        $link = ($definition['provider'])();

        return is_array($link) ? ['label' => (string)$link['label'], 'url' => (string)$link['url']] : null;
    }

/**
 * Forgets the providers (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
