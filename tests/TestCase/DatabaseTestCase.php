<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Command\SchemaMigrate;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use Nata\Cache\Cache;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Base class for the database tests.
 *
 * The schema of the _test database is rebuilt once per run from the migrations
 * (core and domains) and from tests/fixtures/test_schema.sql. Each test runs in a
 * transaction that is rolled back at the end.
 */
abstract class DatabaseTestCase extends TestCase {

/**
 * Whether the schema has already been rebuilt in this run.
 *
 * @var bool
 */
    protected static bool $_schemaReady = false;

/**
 * Prepares the database and opens the test transaction.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();

        if (!self::$_schemaReady) {
            self::_rebuildSchema();
            self::$_schemaReady = true;
        }
        self::_connection()->executeStatement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

        TableRegistry::clear();
        Features::clearCache();
        // The login attempt limits live in the cache: each test starts without failures.
        Cache::clear(false, 'rate_limit');
        self::_connection()->beginTransaction();
    }

/**
 * Rolls back the test transaction and confirms that no tenant was left set.
 *
 * @return void
 */
    protected function tearDown(): void {
        $connection = self::_connection();
        while ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        TableRegistry::clear();
        Features::clearCache();

        $tenantLeftSet = TenantContext::isSet();
        parent::tearDown();
        $this->assertFalse($tenantLeftSet, 'The test left a tenant set in the TenantContext.');
    }

/**
 * Creates a tenant (the tenants table is global, without scoping).
 *
 * @param string $slug Slug.
 * @param array $data Other fields.
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 */
    protected function createTenant(string $slug, array $data = []): Tenant {
        $tenant = TableRegistry::get('Tenancy.Tenants')->save($data + [
            'slug' => $slug,
            'name' => 'Freguesia de ' . ucfirst($slug),
            'domain' => $slug . '.localhost',
            'primary_color' => '#1f5f8b',
            'secondary_color' => '#8b3a1f',
            'active' => 1,
        ]);
        $this->assertNotEmpty($tenant->id);

        return $tenant;
    }

/**
 * Runs $callback with $tenant as the current tenant.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @param callable $callback Code.
 * @return mixed
 */
    protected function withTenant(Tenant $tenant, callable $callback): mixed {
        return TenantContext::run($tenant, $callback);
    }

/**
 * Enables or disables features for a tenant.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @param array<string, bool> $states feature => enabled.
 * @return void
 */
    protected function setFeatures(Tenant $tenant, array $states): void {
        $this->withTenant($tenant, function () use ($states) {
            foreach ($states as $feature => $enabled) {
                Features::set($feature, $enabled);
            }
        });
    }

/**
 * Doctrine connection to the test database.
 *
 * @return \Doctrine\DBAL\Connection
 */
    protected static function _connection() {
        return ConnectionManager::get('test')->getDoctrineConnection();
    }

/**
 * Drops every table of the _test database and applies the migrations and the test tables.
 *
 * @return void
 * @throws \RuntimeException If the database is not a test database.
 */
    protected static function _rebuildSchema(): void {
        $connection = self::_connection();
        $databaseName = (string)$connection->fetchOne('SELECT DATABASE()');
        if (!str_ends_with($databaseName, '_test')) {
            throw new RuntimeException(sprintf('Refused to rebuild "%s": it is not a *_test database.', $databaseName));
        }

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($connection->fetchFirstColumn('SHOW TABLES') as $table) {
            $connection->executeStatement('DROP TABLE `' . $table . '`');
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        $files = SchemaMigrate::files();
        $files['tests/fixtures/test_schema.sql'] = ROOT . 'tests' . DS . 'fixtures' . DS . 'test_schema.sql';
        foreach ($files as $path) {
            foreach (SchemaMigrate::statements((string)file_get_contents($path)) as $statement) {
                $connection->executeStatement($statement);
            }
        }
    }

}
