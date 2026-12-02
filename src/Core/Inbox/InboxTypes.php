<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox;

use App\Core\Features\Features;
use Closure;
use Nata\ORM\Entity;

/**
 * Types of request of the inbox, registered by the modules in their bootstrap
 * (the core never knows the modules): the module's key, its name, the key used
 * in the inbox's URL filter, the feature that turns it on, the page of a
 * request in the management area and, optionally, a guard that refuses a
 * status (e.g. "done" before the identity was checked in person).
 */
class InboxTypes {

/**
 * Registered types: type => definition.
 *
 * @var array<string, array{label: string, filter: string, feature: string, adminPath: \Closure, guard: \Closure|null}>
 */
    private static array $_types = [];

/**
 * Registers a type.
 *
 * @param string $type Key stored in inbox_items.type (e.g. 'issues').
 * @param string $label Name (pt-PT), e.g. 'Ocorrências'.
 * @param string $filter Key of the ?tipo= filter (pt-PT, e.g. 'ocorrencias').
 * @param string $feature Feature that turns it on.
 * @param \Closure $adminPath fn (int $sourceId): string, the page of a request in the management area.
 * @param \Closure|null $guard fn (\Nata\ORM\Entity $item, string $status): ?string, a message (pt-PT) that refuses the status, or null.
 * @return void
 */
    public static function register(string $type, string $label, string $filter, string $feature, Closure $adminPath, ?Closure $guard = null): void {
        self::$_types[$type] = [
            'label' => $label,
            'filter' => $filter,
            'feature' => $feature,
            'adminPath' => $adminPath,
            'guard' => $guard,
        ];
    }

/**
 * Types whose feature is on for the current tenant: type => label.
 *
 * @return array<string, string>
 */
    public static function enabled(): array {
        $types = [];
        foreach (self::$_types as $type => $definition) {
            if (Features::enabled($definition['feature'])) {
                $types[$type] = $definition['label'];
            }
        }

        return $types;
    }

/**
 * Key of the URL filter of each type: filter => type.
 *
 * @return array<string, string>
 */
    public static function filters(): array {
        $filters = [];
        foreach (self::$_types as $type => $definition) {
            $filters[$definition['filter']] = $type;
        }

        return $filters;
    }

/**
 * Key of the URL filter of a type.
 *
 * @param string $type Type.
 * @return string
 */
    public static function filter(string $type): string {
        return self::$_types[$type]['filter'] ?? $type;
    }

/**
 * Name of a type (the key itself when not registered).
 *
 * @param string $type Type.
 * @return string
 */
    public static function label(string $type): string {
        return self::$_types[$type]['label'] ?? $type;
    }

/**
 * Page of a request in the management area.
 *
 * @param string $type Type.
 * @param int $sourceId Module's row.
 * @return string
 */
    public static function adminPath(string $type, int $sourceId): string {
        return isset(self::$_types[$type]) ? (string)(self::$_types[$type]['adminPath'])($sourceId) : '/gestao/pedidos';
    }

/**
 * Message of the type's guard refusing a status, or null.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $status New status.
 * @return string|null
 */
    public static function refusal(Entity $item, string $status): ?string {
        $guard = self::$_types[(string)$item->type]['guard'] ?? null;

        return $guard === null ? null : $guard($item, $status);
    }

/**
 * Forgets every type (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_types = [];
    }

}
