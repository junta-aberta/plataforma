<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\SchemaMigrate;
use TestCase\DatabaseTestCase;

/**
 * The migrations of the modules are named by their path in plugins/; those
 * recorded when the modules lived in Domain/ are renamed, once.
 */
class SchemaMigrateTest extends DatabaseTestCase {

/**
 * Every migration of a module is under plugins/.
 *
 * @return void
 */
    public function testModuleMigrationsAreInPlugins(): void {
        $moduleNames = array_filter(array_keys(SchemaMigrate::files()), fn ($name) => !str_starts_with($name, 'config/') && !str_starts_with($name, 'site/'));
        $this->assertNotEmpty($moduleNames);
        foreach ($moduleNames as $name) {
            $this->assertMatchesRegularExpression('#^plugins/[A-Z][A-Za-z]+/config/schema/[^/]+\.sql$#', $name);
        }
    }

/**
 * Domain/<X>/... becomes plugins/<X>/...; the core's names stay; running it
 * again changes nothing.
 *
 * @return void
 */
    public function testRenamesTheMigrationsRecordedInDomain(): void {
        $db = self::_connection();
        $db->executeStatement('CREATE TEMPORARY TABLE `schema_updates` (`name` varchar(190) NOT NULL, `applied_at` datetime NOT NULL, PRIMARY KEY (`name`))');
        try {
            foreach (['Domain/News/config/schema/2026-12-01_100_news.sql', 'config/schema/updates/2026-12-01_000_core.sql', 'site/2026-12-03_300_site_tables.sql'] as $name) {
                $db->executeStatement('INSERT INTO schema_updates (name, applied_at) VALUES (?, UTC_TIMESTAMP())', [$name]);
            }

            $this->assertSame(1, SchemaMigrate::renameModuleMigrations($db));
            $this->assertSame(0, SchemaMigrate::renameModuleMigrations($db), 'Idempotent.');

            $names = $db->fetchFirstColumn('SELECT name FROM schema_updates ORDER BY name');
            $this->assertSame(['config/schema/updates/2026-12-01_000_core.sql', 'plugins/News/config/schema/2026-12-01_100_news.sql', 'site/2026-12-03_300_site_tables.sql'], $names);
        } finally {
            $db->executeStatement('DROP TEMPORARY TABLE schema_updates');
        }
    }

}
