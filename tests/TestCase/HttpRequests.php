<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Application;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;

/**
 * HTTP requests in the tests: the full middleware queue and the controller, without
 * Apache. Keeps the cookies between requests (like a browser) and, when set, uses an
 * in-memory session (MemorySession).
 *
 * Exceptions thrown before the error middleware (e.g. a host without a tenant) reach
 * the test.
 */
trait HttpRequests {

/**
 * Last response.
 *
 * @var \Nata\Http\Response|null
 */
    protected ?Response $_response = null;

/**
 * Cookies kept between requests.
 *
 * @var array<string, string>
 */
    protected array $_cookies = [];

/**
 * Session of the requests (null: the core one, which does not start on the CLI).
 *
 * @var \TestCase\MemorySession|null
 */
    protected ?MemorySession $_testSession = null;

/**
 * Makes a GET request.
 *
 * @param string $host Request host (decides the tenant).
 * @param string $path Path, with the query string if any.
 * @param \Nata\Http\MiddlewareQueue|null $queue Custom middleware queue (by default, the application's).
 * @return \Nata\Http\Response
 */
    protected function get(string $host, string $path, ?MiddlewareQueue $queue = null): Response {
        return $this->_request('GET', $host, $path, [], $queue);
    }

/**
 * Makes a POST request (with the CSRF token from the cookie, unless another is given).
 *
 * @param string $host Request host.
 * @param string $path Path.
 * @param array $data Form data.
 * @param bool $withCsrf Whether to add the CSRF token from the cookie.
 * @return \Nata\Http\Response
 */
    protected function post(string $host, string $path, array $data = [], bool $withCsrf = true): Response {
        if ($withCsrf && !array_key_exists('_csrfToken', $data) && isset($this->_cookies['csrfToken'])) {
            $data['_csrfToken'] = $this->_cookies['csrfToken'];
        }

        return $this->_request('POST', $host, $path, $data, null);
    }

/**
 * Body of the last response.
 *
 * @return string
 */
    protected function body(): string {
        return (string)$this->_response?->body();
    }

/**
 * Location header of the last response.
 *
 * @return string|null
 */
    protected function location(): ?string {
        $headers = (array)$this->_response?->header();

        return $headers['Location'] ?? null;
    }

/**
 * Makes the request.
 *
 * @param string $method GET or POST.
 * @param string $host Host.
 * @param string $path Path.
 * @param array $data POST data.
 * @param \Nata\Http\MiddlewareQueue|null $queue Custom queue.
 * @return \Nata\Http\Response
 */
    protected function _request(string $method, string $host, string $path, array $data, ?MiddlewareQueue $queue): Response {
        $saved = [$_SERVER, $_GET, $_POST, $_COOKIE];
        $query = (string)parse_url($path, PHP_URL_QUERY);
        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $path;
        $_SERVER['QUERY_STRING'] = $query;
        $_SERVER['HTTP_HOST'] = $host;
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['PHP_SELF'] = '/index.php';
        if ($method === 'POST') {
            $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
        }
        parse_str($query, $_GET);
        $_POST = $data;
        $_COOKIE = $this->_cookies;

        try {
            if ($queue === null) {
                $application = new Application(ROOT . 'config' . DS);
                $queue = $application->middleware(new MiddlewareQueue());
                $queue->add($application);
            }
            $request = $this->_testSession === null ? new Request() : new RequestWithSession($this->_testSession);
            $response = (new Runner())->run($queue, $request, new Response());
        } finally {
            [$_SERVER, $_GET, $_POST, $_COOKIE] = $saved;
        }

        foreach ((array)$response->cookie() as $name => $cookie) {
            $this->_cookies[(string)$name] = (string)(is_array($cookie) ? ($cookie['value'] ?? '') : $cookie);
        }

        return $this->_response = $response;
    }

}
