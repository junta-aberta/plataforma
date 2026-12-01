<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Features;

use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Feature toggles per freguesia.
 *
 * The existing features are in config/features.php (Features.available). The
 * state of each one is in tenant_features: with no row, or with enabled = 0, the
 * feature is disabled.
 *
 * In controllers: Features::enabled('news'). In views: the $features variable
 * (feature => bool), set by the base controller. Routes with the 'feature'
 * parameter return 404 when the feature is disabled (CheckFeature middleware).
 */
class Features {

/**
 * State read from the database, per tenant: [tenantId => [feature => [enabled, config]]].
 *
 * @var array<int, array<string, array{enabled: bool, config: array}>>
 */
    private static array $_state = [];

/**
 * Existing features (key => name).
 *
 * @return array<string, string>
 */
    public static function available(): array {
        return (array)Configure::read('Features.available');
    }

/**
 * Whether the feature is enabled in the current tenant.
 *
 * @param string $feature Feature key.
 * @return bool
 * @throws \InvalidArgumentException Unknown feature.
 */
    public static function enabled(string $feature): bool {
        self::_validate($feature);

        return self::_tenantState()[$feature]['enabled'] ?? false;
    }

/**
 * Configuration of the feature in the current tenant.
 *
 * @param string $feature Feature key.
 * @return array
 * @throws \InvalidArgumentException Unknown feature.
 */
    public static function config(string $feature): array {
        self::_validate($feature);

        return self::_tenantState()[$feature]['config'] ?? [];
    }

/**
 * Map feature => enabled, of every existing feature (for the views).
 *
 * @return array<string, bool>
 */
    public static function map(): array {
        $map = [];
        foreach (array_keys(self::available()) as $feature) {
            $map[$feature] = self::enabled($feature);
        }

        return $map;
    }

/**
 * Enables or disables a feature in the current tenant.
 *
 * @param string $feature Feature key.
 * @param bool $enabled New state.
 * @param array|null $config Configuration (null keeps the current one).
 * @return void
 * @throws \InvalidArgumentException Unknown feature.
 */
    public static function set(string $feature, bool $enabled, ?array $config = null): void {
        self::_validate($feature);
        $table = TableRegistry::get('Features.TenantFeatures');
        $existingRow = $table->find()->where(['TenantFeatures.feature' => $feature])->first();

        $data = ['feature' => $feature, 'enabled' => $enabled ? 1 : 0];
        if ($config !== null) {
            // JSON column: the array is encoded by the ORM.
            $data['config'] = $config;
        }
        if ($existingRow) {
            $data['id'] = $existingRow->id;
        }
        $table->save($data);

        self::clearCache();
    }

/**
 * Forgets the state read (after changes, or between tests).
 *
 * @return void
 */
    public static function clearCache(): void {
        self::$_state = [];
    }

/**
 * State of the current tenant's features (read once per tenant).
 *
 * @return array<string, array{enabled: bool, config: array}>
 */
    private static function _tenantState(): array {
        $tenantId = TenantContext::id();
        if (isset(self::$_state[$tenantId])) {
            return self::$_state[$tenantId];
        }

        $state = [];
        $rows = TableRegistry::get('Features.TenantFeatures')->find()->hydrate(false)->toArray();
        foreach ($rows as $row) {
            $config = $row['config'] ?? null;
            if (is_string($config)) {
                $config = json_decode($config, true);
            }
            $state[(string)$row['feature']] = [
                'enabled' => (bool)$row['enabled'],
                'config' => is_array($config) ? $config : [],
            ];
        }

        return self::$_state[$tenantId] = $state;
    }

/**
 * Ensures the feature exists.
 *
 * @param string $feature Feature key.
 * @return void
 * @throws \InvalidArgumentException Unknown feature.
 */
    private static function _validate(string $feature): void {
        if (!array_key_exists($feature, self::available())) {
            throw new InvalidArgumentException(sprintf('Unknown feature: %s', $feature));
        }
    }

}
