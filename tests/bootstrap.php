<?php
/**
 * Test bootstrap.
 *
 * Loads the application configuration (without dispatching a request) and points every
 * table at the 'test' connection (DB_TEST_NAME, which must end in _test). The schema is
 * rebuilt from the migrations once per run (TestCase\DatabaseTestCase). Files go to
 * var/tests/ (var/tests/worker-<n>/ in a process of bin/test-parallel.php).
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
use TestCase\Fixture\FakeFacebookClient;

define('DS', DIRECTORY_SEPARATOR);
define('ROOT', dirname(__DIR__) . DS);
define('APP_DIR', 'src');
define('APP', ROOT . APP_DIR . DS);
// A process of bin/test-parallel.php (TEST_WORKER=<n>, with its own DB_TEST_NAME) has its
// own folder, var/tests/worker-<n>/, shared with its HTTP servers (tests/Http/router.php).
$testWorker = (string)getenv('TEST_WORKER');
define('TEST_ROOT', ROOT . 'var' . DS . 'tests' . DS . (ctype_digit($testWorker) ? 'worker-' . $testWorker . DS : ''));
unset($testWorker);
define('TMP', TEST_ROOT . 'tmp' . DS);
define('LOGS', TEST_ROOT . 'logs' . DS);

require ROOT . 'vendor' . DS . 'autoload.php';

ClassLoader::register();

$testFilesDir = TEST_ROOT . 'files' . DS;
foreach ([TMP, TMP . 'cache', TMP . 'sessions', LOGS, $testFilesDir . 'private', $testFilesDir . 'public'] as $directory) {
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
}

// The product site's area (App\Core\Site\SiteArea) on the base domain, as in production:
// the test plugin of tests/fixtures/site, or the site's repository to run its own tests
// (SITE_TEST_PLUGIN_PATH=../site vendor/bin/phpunit ../site/tests). Set before the bootstrap,
// and in the environment, so that the server of the HTTP tests (tests/Http/router.php) gets it.
$siteTestPath = (string)getenv('SITE_TEST_PLUGIN_PATH');
// The tests have their own salt (NataPHP warns on an empty one), the same in the server of the HTTP tests.
foreach (['SECURITY_SALT' => 'junta-aberta-tests-only-' . str_repeat('5a17', 10), 'SITE_HOST' => 'junta-aberta.test','SITE_PLUGIN_PATH' => $siteTestPath !== '' ? $siteTestPath : ROOT . 'tests' . DS . 'fixtures' . DS . 'site'] as $siteKey => $siteValue) {
    putenv($siteKey . '=' . $siteValue);
    $_SERVER[$siteKey] = $siteValue;
}
unset($siteTestPath, $siteKey, $siteValue);

(new Application(ROOT . 'config' . DS))->bootstrap();

// The tests never touch the development or the production database.
Configure::write('debug', true);
Configure::write('Database.config', 'test');
Configure::write('Files.privateDir', $testFilesDir . 'private');
Configure::write('Files.publicDir', $testFilesDir . 'public');
Configure::write('Exports.dir', $testFilesDir . 'exports');
Configure::write('Tenancy.baseDomain', 'junta-aberta.test');
Configure::write('Tenancy.platformHost', 'admin.junta-aberta.test');
// Test-only keys (never used in any other environment).
Configure::write('Secrets', [
    'hmacKey' => base64_encode(str_repeat('h', 32)),
    'encryptionKey' => base64_encode(str_repeat('s', 32)),
]);

// The tests never call IPMA: a closed local port fails at once (as in tests/Http/router.php).
Configure::write('Weather.baseUrl', 'http://127.0.0.1:9');
// Nor E-REDES (the import tests give the client their fixtures).
Configure::write('Outages.eredes.baseUrl', 'http://127.0.0.1:9');
// Nor the bus networks: none is offered; the tests write their own, with
// local files (file://) as the catalogue and the feed.
Configure::write('Transit.networks', []);
Configure::write('Transit.allowFileUrls', true);
// Nor Facebook: a fake client (TestCase\Fixture\FakeFacebookClient) answers
// what the test configures and writes down the requests.
Configure::write('Facebook.appId', 'test-app');
Configure::write('Facebook.appSecret', 'test-app-secret');
Configure::write('Facebook.clientClass', FakeFacebookClient::class);

// The password of the sample accounts in development (DEV_PASSWORD of the .env)
// never reaches the tests: the seed gives the accounts only the setup link.
unset($_SERVER['DEV_PASSWORD'], $_ENV['DEV_PASSWORD']);
putenv('DEV_PASSWORD');

// The test database is rebuilt on every run (ids repeat): nothing in the cache survives.
foreach (['default', 'hourly', 'rate_limit', 'daily'] as $cacheConfig) {
    Cache::clear(false, $cacheConfig);
}

// The bootstrap's error handler would render pages; PHPUnit has to see the errors.
restore_error_handler();
restore_exception_handler();
