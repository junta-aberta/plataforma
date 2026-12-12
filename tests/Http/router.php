<?php
/**
 * Router of the HTTP tests (TestCase\HttpTestCase).
 *
 * The real application behind PHP's built-in server, on the *test* database
 * (DB_TEST_NAME), with the test files, keys and hosts of tests/bootstrap.php.
 * Only for `php -S`, started by the tests; never deployed.
 *
 * Test-only additions, which exist nowhere else:
 * - GET /__test-server-id answers the id given by HttpTestCase (proof that this
 *   server, and not another run's on the same port, is the one answering);
 * - the X-Test-Remote-Addr header sets the client IP (REMOTE_ADDR), so that the
 *   per-IP login limits can be tested with several IPs;
 * - /__test/throw/<status> (any host) throws an exception with that HTTP status
 *   inside the request's tenant (after TenantErrorPages): the error pages are
 *   tested end to end without a real route that fails;
 * - the file policy 'test-allowed' allows every file of that category.
 *
 * @license EUPL-1.2
 */

use App\Application;
use App\Core\Files\FilePolicy;
use App\Core\Tenancy\Middleware\TenantErrorPages;
use Nata\Core\ClassLoader;
use Nata\Core\Configure;
use TestCase\Fixture\FakeFacebookClient;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;
use Nata\Http\Server;
use Nata\Http\Server\MiddlewareInterface;

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$requestPath = (string)parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($requestPath === '/__test-server-id') {
    header('Content-Type: text/plain');
    echo (string)getenv('JUNTA_ABERTA_TEST_SERVER_ID');

    return true;
}

// Existing files of public/ (CSS, scripts, fonts, images) are served as they are.
if ($requestPath !== '/' && !str_contains($requestPath, '..') && is_file(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . str_replace('/', DIRECTORY_SEPARATOR, $requestPath))) {
    return false;
}

if (isset($_SERVER['HTTP_X_TEST_REMOTE_ADDR']) && filter_var($_SERVER['HTTP_X_TEST_REMOTE_ADDR'], FILTER_VALIDATE_IP) !== false) {
    $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_X_TEST_REMOTE_ADDR'];
}

define('DS', DIRECTORY_SEPARATOR);
define('ROOT', dirname(__DIR__, 2) . DS);
define('APP_DIR', 'src');
define('APP', ROOT . APP_DIR . DS);
// The folder of the test process that started this server (tests/bootstrap.php).
$testWorker = (string)getenv('TEST_WORKER');
define('TEST_ROOT', ROOT . 'var' . DS . 'tests' . DS . (ctype_digit($testWorker) ? 'worker-' . $testWorker . DS : ''));
unset($testWorker);
define('TMP', TEST_ROOT . 'http' . DS);
define('LOGS', TMP . 'logs' . DS);
define('FULL_BASE_URL', 'http://' . $_SERVER['HTTP_HOST']);

// A run on its own test database (DB_TEST_NAME in the environment): the server takes it,
// not the one in .env, which Configure::loadEnv() would otherwise put in $_SERVER.
if (getenv('DB_TEST_NAME') !== false && getenv('DB_TEST_NAME') !== '') {
    $_SERVER['DB_TEST_NAME'] = getenv('DB_TEST_NAME');
}

// The salt and the product site's area of tests/bootstrap.php (in the environment), not the ones in .env.
foreach (['SECURITY_SALT', 'SITE_HOST', 'SITE_PLUGIN_PATH'] as $variable) {
    $_SERVER[$variable] = (string)getenv($variable);
}

require ROOT . 'vendor' . DS . 'autoload.php';

ClassLoader::register();

foreach ([TMP . 'cache', TMP . 'sessions', LOGS] as $testDirectory) {
    if (!is_dir($testDirectory)) {
        mkdir($testDirectory, 0775, true);
    }
}

/**
 * Test-only middleware: /__test/throw/<status> throws an exception with that
 * HTTP status (a RuntimeException for 5xx), inside the tenant of the request.
 */
class ThrowOnTestPath implements MiddlewareInterface {

/**
 * Throws on the test path; continues the queue otherwise.
 *
 * @param \Nata\Http\Request $request Request.
 * @param \Nata\Http\Response $response Response.
 * @param \Nata\Http\Runner $next Rest of the queue.
 * @return \Nata\Http\Response
 * @throws \Exception On the test path.
 */
    public function process(Request $request, Response $response, Runner $next) {
        $path = (string)parse_url((string)$request->here(false), PHP_URL_PATH);
        if (preg_match('#^/__test/throw/(\d{3})$#', $path, $match)) {
            $statusCode = (int)$match[1];
            if ($statusCode >= 500) {
                throw new RuntimeException('secret internal detail');
            }
            throw new Exception('Erro de teste', $statusCode);
        }

        return $next->process($request, $response);
    }

}

/**
 * The application with the test configuration applied after the normal bootstrap.
 */
class HttpTestApplication extends Application {

/**
 * Bootstrap, then point the application at the test database, files, keys and hosts.
 *
 * @return void
 */
    public function bootstrap() {
        parent::bootstrap();
        $testFilesDir = TEST_ROOT . 'files' . DS;
        Configure::write('debug', true);
        Configure::write('Database.config', 'test');
        Configure::write('Files.privateDir', $testFilesDir . 'private');
        Configure::write('Files.publicDir', $testFilesDir . 'public');
        Configure::write('Exports.dir', $testFilesDir . 'exports');
        Configure::write('Tenancy.baseDomain', 'junta-aberta.test');
        Configure::write('Tenancy.platformHost', 'admin.junta-aberta.test');
        Configure::write('Secrets', [
            'hmacKey' => base64_encode(str_repeat('h', 32)),
            'encryptionKey' => base64_encode(str_repeat('s', 32)),
        ]);
        // The ini keys have dots: the array is written whole.
        Configure::write('Session.ini', ['session.save_path' => TMP . 'sessions'] + (array)Configure::read('Session.ini'));
        Configure::write('View.minifyHtml', false);
        Configure::write('Response.compress', false);
        // The tests never call IPMA: a closed local port fails at once (the
        // weather tests put IPMA's answer in the cache).
        Configure::write('Weather.baseUrl', 'http://127.0.0.1:9');
        // The tests post forms straight away, without the bot trap's fields:
        // it is off, except where a test turns it on (BotProtectionHttpTest).
        Configure::write('BotProtection.enabled', false);
        // Nor E-REDES (the suggestions of /gestao/cortes/e-redes stay empty).
        Configure::write('Outages.eredes.baseUrl', 'http://127.0.0.1:9');
        // Nor the bus networks (as in tests/bootstrap.php).
        Configure::write('Transit.networks', []);
        Configure::write('Transit.allowFileUrls', true);
        // Nor Facebook: a fake client (TestCase\Fixture\FakeFacebookClient) answers
        // what the test configures and writes down the requests.
        Configure::write('Facebook.appId', 'test-app');
        Configure::write('Facebook.appSecret', 'test-app-secret');
        Configure::write('Facebook.clientClass', FakeFacebookClient::class);
        FilePolicy::register('test-allowed', fn () => true);

        // Per-test configuration (HttpTestCase::configureServer()).
        $overridesFile = TMP . 'config-overrides.json';
        if (is_file($overridesFile)) {
            foreach ((array)json_decode((string)file_get_contents($overridesFile), true) as $key => $value) {
                Configure::write($key, $value);
            }
        }
    }

/**
 * The application's queue, with the test-only thrower right after TenantErrorPages.
 *
 * @param \Nata\Http\MiddlewareQueue $middlewareQueue Queue.
 * @return \Nata\Http\MiddlewareQueue
 */
    public function middleware(MiddlewareQueue $middlewareQueue) {
        return parent::middleware($middlewareQueue)->insertAfter(TenantErrorPages::class, new ThrowOnTestPath());
    }

}

(new Server(new HttpTestApplication(ROOT . 'config' . DS)))->run();
