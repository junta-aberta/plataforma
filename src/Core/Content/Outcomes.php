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
 * What happened in one module that another module acts on, by purpose (e.g.
 * 'services.dog_licence.done': a request of the service made from the
 * template «Licença de canídeo» was concluded), so a module can follow what
 * another does without knowing its classes or its tables.
 *
 * The core never depends on a module: the module where it happens publishes
 * the outcome with plain data (`Outcomes::publish()`), and the modules that
 * act on it listen in their bootstrap (`Outcomes::listen()`). Only the
 * listeners of the enabled features run, in the current tenant.
 */
class Outcomes {

/**
 * Registered listeners: purpose => name => definition.
 *
 * @var array<string, array<string, array{feature: string, listener: \Closure}>>
 */
    private static array $_listeners = [];

/**
 * Listens to the outcomes of a purpose.
 *
 * @param string $purpose Purpose (e.g. 'services.dog_licence.done').
 * @param string $name Name of the listener (one per name and purpose).
 * @param string $feature Feature that enables it.
 * @param \Closure $listener fn (array $data): void.
 * @return void
 */
    public static function listen(string $purpose, string $name, string $feature, Closure $listener): void {
        self::$_listeners[$purpose][$name] = ['feature' => $feature, 'listener' => $listener];
    }

/**
 * Whether some enabled listener follows a purpose in the current tenant (the
 * publisher can skip building the data).
 *
 * @param string $purpose Purpose.
 * @return bool
 */
    public static function followed(string $purpose): bool {
        foreach (self::$_listeners[$purpose] ?? [] as $definition) {
            if (Features::enabled($definition['feature'])) {
                return true;
            }
        }

        return false;
    }

/**
 * Tells the enabled listeners of a purpose what happened.
 *
 * @param string $purpose Purpose.
 * @param array<string, mixed> $data Plain data (no entities of the publisher).
 * @return int Listeners that ran.
 */
    public static function publish(string $purpose, array $data): int {
        $ran = 0;
        foreach (self::$_listeners[$purpose] ?? [] as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            ($definition['listener'])($data);
            $ran++;
        }

        return $ran;
    }

/**
 * Forgets the listeners (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_listeners = [];
    }

}
