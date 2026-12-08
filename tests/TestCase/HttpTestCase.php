<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Tests that go through real HTTP requests: middleware, routing, controllers,
 * sessions, CSRF and templates.
 *
 * NataPHP's redirect() (also the Auth component's) calls exit(), so the
 * controllers cannot run inside PHPUnit. The application runs instead in PHP's
 * built-in server (tests/Http/router.php), on the same test database, with the
 * same test files, keys and hosts as tests/bootstrap.php. The tenant of a
 * request is resolved by its Host header, so every request names its host.
 *
 * The server has its own connection, so these tests do not run in a rolled
 * back transaction: what they write is committed, and every table is emptied
 * after each test. The server's cache (login attempt limits, features) is
 * emptied before each test, because the ids repeat.
 */
abstract class HttpTestCase extends DatabaseTestCase {

/**
 * Path where the test router answers its id.
 *
 * @var string
 */
    public const SERVER_ID_PATH = '/__test-server-id';

/**
 * Environment variable that gives the router its id.
 *
 * @var string
 */
    public const SERVER_ID_ENV = 'JUNTA_ABERTA_TEST_SERVER_ID';

/**
 * Platform host of the tests (Tenancy.platformHost).
 *
 * @var string
 */
    public const PLATFORM_HOST = 'admin.junta-aberta.test';

/**
 * Name of the session cookie (Session.cookie).
 *
 * @var string
 */
    public const SESSION_COOKIE = 'junta_aberta';

/**
 * Built-in server process.
 *
 * @var resource|null
 */
    protected static $_server = null;

/**
 * Port of the built-in server.
 *
 * @var int
 */
    protected static int $_port = 0;

/**
 * Random id of this class's server, answered by the router at SERVER_ID_PATH.
 *
 * @var string
 */
    protected static string $_serverId = '';

/**
 * Cookies of the current "browser" (name => value). One jar for every host:
 * a test can send a cookie of one host to another and see the server refuse it.
 *
 * @var array<string, string>
 */
    protected array $_cookies = [];

/**
 * Last response.
 *
 * @var array{status: int, headers: array<string, string>, body: string}|null
 */
    protected ?array $_response = null;

/**
 * Starts the built-in server for this test class.
 *
 * The port is a free one given by the system, and the server must answer with
 * this class's id: on Windows a second `php -S` on a port already in use starts
 * without an error and never receives a request, so a server of another run
 * would answer instead.
 *
 * @return void
 * @throws \RuntimeException When the server does not start, or another server answers on its port.
 */
    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();

        self::$_port = self::_freePort();
        self::$_serverId = bin2hex(random_bytes(16));
        $command = [
            PHP_BINARY,
            '-d', 'display_errors=0',
            '-d', 'xdebug.mode=off',
            '-S', '127.0.0.1:' . self::$_port,
            '-t', ROOT . 'public',
            ROOT . 'tests' . DS . 'Http' . DS . 'router.php',
        ];
        $nullDevice = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $descriptors = [0 => ['file', $nullDevice, 'r'], 1 => ['file', $nullDevice, 'w'], 2 => ['file', $nullDevice, 'w']];
        $environment = [self::SERVER_ID_ENV => self::$_serverId] + getenv();
        self::$_server = proc_open($command, $descriptors, $pipes, ROOT, $environment, ['bypass_shell' => true]);
        if (!is_resource(self::$_server)) {
            throw new RuntimeException('Could not start the built-in server.');
        }

        $context = stream_context_create(['http' => ['timeout' => 1, 'ignore_errors' => true]]);
        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            if (!proc_get_status(self::$_server)['running']) {
                throw new RuntimeException('The built-in server stopped right after starting on port ' . self::$_port . '.');
            }
            $answer = @file_get_contents('http://127.0.0.1:' . self::$_port . self::SERVER_ID_PATH, false, $context);
            if ($answer === self::$_serverId) {
                return;
            }
            if ($answer !== false) {
                throw new RuntimeException('Another server answers on port ' . self::$_port . ' (another test run?): the requests would not reach this class\'s server.');
            }
            usleep(100000);
        }
        throw new RuntimeException('The built-in server did not answer on port ' . self::$_port . '.');
    }

/**
 * A port that is free now, chosen by the system.
 *
 * @return int Port.
 * @throws \RuntimeException When no socket can be opened.
 */
    protected static function _freePort(): int {
        $probe = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        if ($probe === false) {
            throw new RuntimeException('Could not find a free port: ' . $errorMessage);
        }
        $address = (string)stream_socket_get_name($probe, false);
        fclose($probe);

        return (int)substr($address, (int)strrpos($address, ':') + 1);
    }

/**
 * Stops the built-in server.
 *
 * @return void
 */
    public static function tearDownAfterClass(): void {
        if (is_resource(self::$_server)) {
            proc_terminate(self::$_server);
            proc_close(self::$_server);
        }
        self::$_server = null;

        parent::tearDownAfterClass();
    }

/**
 * Leaves the per-test transaction (the server must see what the test writes),
 * empties the server's cache and starts without cookies.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        self::_connection()->rollBack();
        self::_emptyDirectory(self::serverTmp() . 'cache');
        if (is_file(self::emailLog())) {
            unlink(self::emailLog());
        }
        $this->_cookies = [];
        $this->_response = null;
    }

/**
 * Empties every table (the writes were committed) and drops the server's
 * per-test configuration.
 *
 * @return void
 */
    protected function tearDown(): void {
        if (is_file(self::_overridesFile())) {
            unlink(self::_overridesFile());
        }
        $connection = self::_connection();
        while ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($connection->fetchFirstColumn('SHOW TABLES') as $tableName) {
            $connection->executeStatement('TRUNCATE TABLE `' . $tableName . '`');
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        parent::tearDown();
    }

/**
 * Temporary directory of the server (the router's TMP).
 *
 * @return string Path, with a trailing separator.
 */
    public static function serverTmp(): string {
        return ROOT . 'var' . DS . 'tests' . DS . 'http' . DS;
    }

/**
 * Configuration of the server for the rest of this test (read by the router on
 * every request), e.g. `['debug' => false]`. Undone in tearDown().
 *
 * @param array<string, mixed> $values Configure key => value.
 * @return void
 */
    protected function configureServer(array $values): void {
        $overridesFile = self::_overridesFile();
        if (!is_dir(dirname($overridesFile))) {
            mkdir(dirname($overridesFile), 0775, true);
        }
        $current = is_file($overridesFile) ? (array)json_decode((string)file_get_contents($overridesFile), true) : [];
        file_put_contents($overridesFile, json_encode($values + $current));
    }

/**
 * File of the server's per-test configuration.
 *
 * @return string Path.
 */
    protected static function _overridesFile(): string {
        return self::serverTmp() . 'config-overrides.json';
    }

/**
 * Deletes the files and folders inside a directory (the directory stays).
 *
 * @param string $directory Directory (inside var/tests/).
 * @return void
 */
    protected static function _emptyDirectory(string $directory): void {
        if (!is_dir($directory)) {
            return;
        }
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($entries as $entry) {
            if ($entry->isDir()) {
                rmdir($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }
    }

/**
 * GET a path on a host.
 *
 * @param string $host Host (decides the tenant).
 * @param string $path Path, with the query string if any.
 * @param array<string, string> $headers Extra headers.
 * @return array{status: int, headers: array<string, string>, body: string} Response.
 */
    protected function get(string $host, string $path, array $headers = []): array {
        return $this->_request('GET', $host, $path, null, $headers);
    }

/**
 * POST form data to a path on a host, with the CSRF token of the cookie
 * (unless the data has one or $withCsrf is false).
 *
 * @param string $host Host.
 * @param string $path Path.
 * @param array $data Form fields.
 * @param bool $withCsrf Whether to add the CSRF token of the cookie.
 * @param array<string, string> $headers Extra headers.
 * @return array{status: int, headers: array<string, string>, body: string} Response.
 */
    protected function post(string $host, string $path, array $data = [], bool $withCsrf = true, array $headers = []): array {
        if ($withCsrf && !array_key_exists('_csrfToken', $data) && $this->csrfToken() !== '') {
            $data['_csrfToken'] = $this->csrfToken();
        }

        return $this->_request('POST', $host, $path, http_build_query($data), $headers + ['Content-Type' => 'application/x-www-form-urlencoded']);
    }

/**
 * Submits a form as nata.form.js does (AJAX): the fields as JSON, the CSRF token
 * of the cookie in the X-CSRF-Token header, asking for JSON.
 *
 * @param string $host Host.
 * @param string $path Path.
 * @param array $data Form fields (under the form's name).
 * @param array<string, string> $headers Extra headers.
 * @return array{status: int, headers: array<string, string>, body: string} Response.
 */
    protected function postAjax(string $host, string $path, array $data, array $headers = []): array {
        return $this->_request('POST', $host, $path, (string)json_encode($data), $headers + [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-CSRF-Token' => $this->csrfToken(),
        ]);
    }

/**
 * POSTs a multipart form (fields and files), as a browser sends a form with a
 * file input, with the CSRF token of the cookie.
 *
 * @param string $host Host.
 * @param string $path Path.
 * @param array $data Form fields (nested arrays become name[key]).
 * @param array<string, array<int, array{name: string, type: string, content: string}>> $files Field name => files.
 * @return array{status: int, headers: array<string, string>, body: string} Response.
 */
    protected function postMultipart(string $host, string $path, array $data, array $files = []): array {
        if (!array_key_exists('_csrfToken', $data) && $this->csrfToken() !== '') {
            $data['_csrfToken'] = $this->csrfToken();
        }
        $boundary = '----junta' . bin2hex(random_bytes(8));
        $body = '';
        foreach (explode('&', http_build_query($data)) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$name, $value] = array_map('urldecode', explode('=', $pair, 2) + [1 => '']);
            $body .= '--' . $boundary . "\r\n" . 'Content-Disposition: form-data; name="' . $name . '"' . "\r\n\r\n" . $value . "\r\n";
        }
        foreach ($files as $field => $fieldFiles) {
            foreach ($fieldFiles as $file) {
                $body .= '--' . $boundary . "\r\n"
                    . 'Content-Disposition: form-data; name="' . $field . '[]"; filename="' . $file['name'] . '"' . "\r\n"
                    . 'Content-Type: ' . $file['type'] . "\r\n\r\n"
                    . $file['content'] . "\r\n";
            }
        }
        $body .= '--' . $boundary . "--\r\n";

        return $this->_request('POST', $host, $path, $body, ['Content-Type' => 'multipart/form-data; boundary=' . $boundary]);
    }

/**
 * Sends a file to an upload field as the NataPHP uploader does: with the
 * field's token (from the last page), asks the signed URL and PUTs the file
 * there. Returns what the uploader posts with the form for that file.
 *
 * @param string $host Host.
 * @param string $elementId Id of the upload element (e.g. "document__main-file").
 * @param array{name: string, type: string, content: string} $file The file.
 * @return array{path: string, store: string, name: string, mime: string, size: int} Posted metadata.
 */
    protected function uploadToField(string $host, string $elementId, array $file): array {
        $this->assertSame(1, preg_match('#<div [^>]*id="' . preg_quote($elementId, '#') . '"[^>]*>#', $this->body(), $tag), 'No upload element ' . $elementId);
        $this->assertSame(1, preg_match('/data-upload-token="([^"]+)"/', $tag[0], $token), 'No upload token');
        $this->assertSame(1, preg_match('/data-store="([^"]+)"/', $tag[0], $store), 'No store');
        $extension = (string)pathinfo($file['name'], PATHINFO_EXTENSION);
        $page = $this->_response;
        $this->_request('POST', $host, '/upload/presigned-form-upload-url', (string)json_encode([
            'name' => $file['name'],
            'type' => $file['type'],
            'mime' => $file['type'],
            'size' => strlen($file['content']),
            'extension' => '.' . $extension,
            'store' => html_entity_decode($store[1], ENT_QUOTES | ENT_HTML5),
            'sha256' => hash('sha256', $file['content']),
            'token' => html_entity_decode($token[1], ENT_QUOTES | ENT_HTML5),
        ]), ['Content-Type' => 'application/json', 'X-CSRF-Token' => $this->csrfToken()]);
        $this->assertSame(200, $this->statusCode(), $this->body());
        $presigned = json_decode($this->body(), true);
        $uploadPath = (string)parse_url((string)$presigned['url'], PHP_URL_PATH) . '?' . (string)parse_url((string)$presigned['url'], PHP_URL_QUERY);
        $this->_request('PUT', $host, $uploadPath, $file['content'], ['Content-Type' => $file['type']]);
        $this->assertSame(200, $this->statusCode(), $this->body());
        $this->_response = $page;

        return [
            'path' => (string)$presigned['path'],
            'store' => (string)$presigned['store'],
            'name' => $file['name'],
            'mime' => $file['type'],
            'size' => strlen($file['content']),
        ];
    }

/**
 * Log of the emails "sent" by the server (Log transport), emptied before each test.
 *
 * @return string Path.
 */
    public static function emailLog(): string {
        return self::serverTmp() . 'logs' . DS . 'email.log';
    }

/**
 * Emails sent by the server in this test: each with to, subject and body (text).
 *
 * @return array<int, array{to: string, subject: string, body: string}>
 */
    protected function sentEmails(): array {
        if (!is_file(self::emailLog())) {
            return [];
        }
        $emails = [];
        foreach (preg_split('/^==== .+ ====\R/m', (string)file_get_contents(self::emailLog()), -1, PREG_SPLIT_NO_EMPTY) as $entry) {
            preg_match('/^To: (.*)\R+Subject: (.*)\R/', $entry, $match);
            $emails[] = ['to' => $match[1] ?? '', 'subject' => $match[2] ?? '', 'body' => $entry];
        }

        return $emails;
    }

/**
 * The first link of the last email whose path starts with $pathPrefix
 * (e.g. "/definir-palavra-passe/").
 *
 * @param string $pathPrefix Start of the path.
 * @return string Path of the link (without scheme and host).
 */
    protected function linkInLastEmail(string $pathPrefix): string {
        $emails = $this->sentEmails();
        $this->assertNotEmpty($emails, 'No email was sent.');
        $this->assertSame(1, preg_match('#https?://[^/\s]+(' . preg_quote($pathPrefix, '#') . '[^\s]*)#', end($emails)['body'], $match), 'No link ' . $pathPrefix . ' in the last email.');

        return $match[1];
    }

/**
 * CSRF token of the current cookies (set by any GET of a page with a form).
 *
 * @return string Token.
 */
    protected function csrfToken(): string {
        return $this->_cookies['csrfToken'] ?? '';
    }

/**
 * Status code of the last response.
 *
 * @return int
 */
    protected function statusCode(): int {
        return (int)($this->_response['status'] ?? 0);
    }

/**
 * Body of the last response.
 *
 * @return string
 */
    protected function body(): string {
        return (string)($this->_response['body'] ?? '');
    }

/**
 * Header of the last response.
 *
 * @param string $name Header name (any case).
 * @return string|null
 */
    protected function header(string $name): ?string {
        return $this->_response['headers'][strtolower($name)] ?? null;
    }

/**
 * Location header of the last response.
 *
 * @return string|null
 */
    protected function location(): ?string {
        return $this->header('Location');
    }

/**
 * Sends a request (no redirects followed) and keeps the cookies it sets.
 *
 * @param string $method HTTP method.
 * @param string $host Host header.
 * @param string $path Path.
 * @param string|null $body Request body.
 * @param array<string, string> $headers Extra headers.
 * @return array{status: int, headers: array<string, string>, body: string} Response.
 */
    protected function _request(string $method, string $host, string $path, ?string $body, array $headers): array {
        $headerLines = ['Host: ' . $host];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        if ($this->_cookies !== []) {
            $cookiePairs = [];
            foreach ($this->_cookies as $name => $value) {
                $cookiePairs[] = $name . '=' . $value;
            }
            $headerLines[] = 'Cookie: ' . implode('; ', $cookiePairs);
        }

        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headerLines),
            'content' => $body ?? '',
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 30,
        ]]);
        $responseBody = (string)file_get_contents('http://127.0.0.1:' . self::$_port . $path, false, $context);
        $responseHeaders = $http_response_header ?? [];

        $status = 0;
        $parsedHeaders = [];
        foreach ($responseHeaders as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $statusMatch)) {
                $status = (int)$statusMatch[1];
                continue;
            }
            [$name, $value] = array_map('trim', explode(':', $line, 2) + [1 => '']);
            if (strtolower($name) === 'set-cookie') {
                $this->_storeCookie($value);
                continue;
            }
            $parsedHeaders[strtolower($name)] = $value;
        }

        return $this->_response = ['status' => $status, 'headers' => $parsedHeaders, 'body' => $responseBody];
    }

/**
 * Keeps (or forgets, when expired) a cookie of a Set-Cookie header.
 *
 * @param string $setCookie Value of the Set-Cookie header.
 * @return void
 */
    protected function _storeCookie(string $setCookie): void {
        $parts = array_map('trim', explode(';', $setCookie));
        [$cookieName, $cookieValue] = explode('=', (string)array_shift($parts), 2) + [1 => ''];
        $expired = $cookieValue === '' || $cookieValue === 'deleted';
        foreach ($parts as $attribute) {
            [$attributeName, $attributeValue] = explode('=', $attribute, 2) + [1 => ''];
            $attributeName = strtolower($attributeName);
            if ($attributeName === 'max-age' && (int)$attributeValue <= 0) {
                $expired = true;
            }
            if ($attributeName === 'expires' && strtotime($attributeValue) !== false && strtotime($attributeValue) < time()) {
                $expired = true;
            }
        }
        if ($expired) {
            unset($this->_cookies[$cookieName]);

            return;
        }
        $this->_cookies[$cookieName] = $cookieValue;
    }

}
