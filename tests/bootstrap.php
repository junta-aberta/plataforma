<?php
/**
 * Test bootstrap.
 *
 * Loads the application configuration (without dispatching a request) and points every
 * table at the 'test' connection (DB_TEST_NAME, which must end in _test). The schema is
 * rebuilt from the migrations once per run (TestCase\DatabaseTestCase). Files go to
 * var/tests/.
 *
 * The HTTP tests (TestCase\HttpTestCase) run the application in PHP's built-in
 * server, with tests/Http/router.php, which applies the same test configuration
 * (database, files, hosts and keys): keep both in step.
 *
 * @license EUPL-1.2
 */

declare(strict_types=1);

use App\Application;
use Nata\Cache\Cache;
use Nata\Core\ClassLoader;
use Nata\Core\Configure;

define('DS', DIRECTORY_SEPARATOR);
define('ROOT', dirname(__DIR__) . DS);
define('APP_DIR', 'src');
define('APP', ROOT . APP_DIR . DS);
define('TMP', ROOT . 'var' . DS . 'tests' . DS . 'tmp' . DS);
define('LOGS', ROOT . 'var' . DS . 'tests' . DS . 'logs' . DS);

require ROOT . 'vendor' . DS . 'autoload.php';

ClassLoader::register();

$testFilesDir = ROOT . 'var' . DS . 'tests' . DS . 'files' . DS;
foreach ([TMP, TMP . 'cache', TMP . 'sessions', LOGS, $testFilesDir . 'private', $testFilesDir . 'public'] as $directory) {
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
}

(new Application(ROOT . 'config' . DS))->bootstrap();

// The tests never touch the development or the production database.
Configure::write('debug', true);
Configure::write('Database.config', 'test');
Configure::write('Files.privateDir', $testFilesDir . 'private');
Configure::write('Files.publicDir', $testFilesDir . 'public');
Configure::write('Tenancy.baseDomain', 'junta-aberta.test');
Configure::write('Tenancy.platformHost', 'admin.junta-aberta.test');
// Test-only keys (never used in any other environment).
Configure::write('Secrets', [
    'hmacKey' => base64_encode(str_repeat('h', 32)),
    'encryptionKey' => base64_encode(str_repeat('s', 32)),
]);

// The password of the sample accounts in development (DEV_PASSWORD of the .env)
// never reaches the tests: the seed gives the accounts only the setup link.
unset($_SERVER['DEV_PASSWORD'], $_ENV['DEV_PASSWORD']);
putenv('DEV_PASSWORD');

// The test database is rebuilt on every run (ids repeat): nothing in the cache survives.
foreach (['default', 'hourly', 'rate_limit'] as $cacheConfig) {
    Cache::clear(false, $cacheConfig);
}

// The bootstrap's error handler would render pages; PHPUnit has to see the errors.
restore_error_handler();
restore_exception_handler();
