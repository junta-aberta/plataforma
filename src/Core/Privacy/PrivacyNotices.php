<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Privacy;

use App\Core\Features\Features;
use Closure;

/**
 * What the site collects about people, for the privacy policy of each tenant
 * (/privacidade): for each kind of treatment, which data, what for, on what
 * legal basis and for how long.
 *
 * The core never depends on a module: the core registers its own treatments
 * (accounts, security records) and each module registers its own in its
 * bootstrap (`PrivacyNotices::register()`). The policy lists those of the
 * enabled features, so it always matches what the site of that freguesia does.
 * The texts are pt-PT and describe what the code really does: a change in what
 * a module collects or keeps changes its notice in the same commit.
 */
class PrivacyNotices {

/**
 * Core treatments (always on).
 *
 * @var string
 */
    public const CORE = 'core';

/**
 * Registered notices: name => definition.
 *
 * @var array<string, array{feature: string, position: int, notice: \Closure}>
 */
    private static array $_notices = [];

/**
 * Registers a treatment.
 *
 * @param string $name Unique name (e.g. 'issues').
 * @param string $feature Feature that enables it (CORE: always).
 * @param int $position Order in the policy (lower first).
 * @param \Closure $notice fn (): array{title: string, data: string, purpose: string, basis: string, retention: string}, in pt-PT (a closure, to read the configured periods).
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $notice): void {
        self::$_notices[$name] = ['feature' => $feature, 'position' => $position, 'notice' => $notice];
    }

/**
 * Treatments of the current tenant (core and enabled features), in order.
 *
 * @return array<int, array{title: string, data: string, purpose: string, basis: string, retention: string}>
 */
    public static function forCurrentTenant(): array {
        $notices = self::$_notices;
        uasort($notices, fn (array $first, array $second) => $first['position'] <=> $second['position']);

        $visible = [];
        foreach ($notices as $definition) {
            if ($definition['feature'] === self::CORE || Features::enabled($definition['feature'])) {
                $visible[] = ($definition['notice'])();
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
        self::$_notices = [];
    }

}
