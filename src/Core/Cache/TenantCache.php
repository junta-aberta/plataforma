<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Cache;

use App\Core\Tenancy\TenantContext;
use Nata\Cache\Cache;

/**
 * Cache with the keys prefixed by the current tenant.
 *
 * Domain code (plugins/) only uses the cache through here: two freguesias never
 * share an entry, even with the same key. Without a tenant, it fails closed
 * (MissingTenantContextException).
 */
class TenantCache {

/**
 * Reads a value.
 *
 * @param string $key Key (without prefix).
 * @param string $config Cache configuration.
 * @return mixed Value, or false if it does not exist.
 */
    public static function read(string $key, string $config = 'default') {
        return Cache::read(self::key($key), $config);
    }

/**
 * Writes a value.
 *
 * @param string $key Key (without prefix).
 * @param mixed $value Value.
 * @param string $config Cache configuration.
 * @return bool
 */
    public static function write(string $key, $value, string $config = 'default'): bool {
        return Cache::write(self::key($key), $value, $config);
    }

/**
 * Deletes a value.
 *
 * @param string $key Key (without prefix).
 * @param string $config Cache configuration.
 * @return bool
 */
    public static function delete(string $key, string $config = 'default'): bool {
        return (bool)Cache::delete(self::key($key), $config);
    }

/**
 * Reads a value, or computes and stores it.
 *
 * @param string $key Key (without prefix).
 * @param callable $compute Returns the value when it is not cached.
 * @param string $config Cache configuration.
 * @return mixed
 */
    public static function remember(string $key, callable $compute, string $config = 'default') {
        return Cache::remember(self::key($key), $compute, $config);
    }

/**
 * Key with the current tenant's prefix.
 *
 * @param string $key Key (without prefix).
 * @return string
 */
    public static function key(string $key): string {
        return 'tenant_' . TenantContext::id() . '_' . $key;
    }

}
