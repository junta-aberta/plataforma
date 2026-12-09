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
 * The migrations of the modules are named by their path in plugins/.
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

}
