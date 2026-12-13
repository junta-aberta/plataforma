<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox;

use App\Core\Features\Features;
use Closure;
use Nata\Log\Log;
use Nata\ORM\Entity;
use Throwable;

/**
 * Types of request of the inbox, registered by the modules in their bootstrap
 * (the core never knows the modules): the module's key, its name, the key used
 * in the inbox's URL filter, the feature that turns it on, the page of a
 * request in the management area and, optionally, a guard that refuses a
 * status (e.g. "done" before the identity was checked in person) and what
 * the module does when a request changes status (e.g. publish an outcome
 * when it is concluded).
 */
class InboxTypes {

/**
 * Registered types: type => definition.
 *
 * @var array<string, array{label: string, filter: string, feature: string, adminPath: \Closure, guard: \Closure|null, onStatus: \Closure|null}>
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
 * @param \Closure|null $onStatus fn (\Nata\ORM\Entity $item, string $previousStatus): void, after the status changed.
 * @return void
 */
    public static function register(string $type, string $label, string $filter, string $feature, Closure $adminPath, ?Closure $guard = null, ?Closure $onStatus = null): void {
        self::$_types[$type] = [
            'label' => $label,
            'filter' => $filter,
            'feature' => $feature,
            'adminPath' => $adminPath,
            'guard' => $guard,
            'onStatus' => $onStatus,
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
 * Tells the module of a request that its status changed (saved and in the
 * history already). A failure of the module is logged and never undoes the
 * change of status: the module's work can be done by hand.
 *
 * @param \Nata\ORM\Entity $item Request (with the new status).
 * @param string $previousStatus Status before.
 * @return void
 */
    public static function statusChanged(Entity $item, string $previousStatus): void {
        $onStatus = self::$_types[(string)$item->type]['onStatus'] ?? null;
        if ($onStatus === null) {
            return;
        }
        try {
            $onStatus($item, $previousStatus);
        } catch (Throwable $throwable) {
            Log::error(sprintf('Inbox item %d (%s): the module failed after the status changed to %s: %s', (int)$item->id, (string)$item->type, (string)$item->status, $throwable->getMessage()));
        }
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
