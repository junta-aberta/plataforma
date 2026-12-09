<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Fixture;

use App\Core\Social\FacebookClient;
use App\Core\Social\FacebookException;
use Nata\Core\Configure;

/**
 * Facebook in the tests (Facebook.clientClass, in tests/bootstrap.php and
 * tests/Http/router.php): nothing leaves the machine. Answers what
 * `FakeFacebook` in the configuration says (HttpTestCase::configureServer()):
 *
 * - `pages`: the pages of the person, [{id, name, access_token, tasks}]
 *   (default: one page);
 * - `error`: [message, code] for every request (e.g. 190, an invalid token);
 * - `log`: file where every request is written, one JSON per line
 *   (default: TMP/facebook-requests.log).
 */
class FakeFacebookClient extends FacebookClient {

/**
 * The page of the tests.
 *
 * @var array<string, mixed>
 */
    public const PAGE = ['id' => '1001', 'name' => 'Junta de Freguesia de Vale Exemplo', 'access_token' => 'page-token-1001', 'tasks' => ['CREATE_CONTENT', 'MANAGE']];

/**
 * The file of the requests.
 *
 * @return string
 */
    public static function logFile(): string {
        return (string)(Configure::read('FakeFacebook.log') ?: TMP . 'facebook-requests.log');
    }

/**
 * The requests made, oldest first.
 *
 * @return array<int, array{method: string, path: string, parameters: array, token: string|null}>
 */
    public static function requests(): array {
        if (!is_file(self::logFile())) {
            return [];
        }
        $lines = array_filter(explode("\n", (string)file_get_contents(self::logFile())));

        return array_values(array_map(fn (string $line): array => (array)json_decode($line, true), $lines));
    }

/**
 * Forgets the requests.
 *
 * @return void
 */
    public static function reset(): void {
        if (is_file(self::logFile())) {
            unlink(self::logFile());
        }
    }

/**
 * Answers like the Graph API, from the configuration.
 *
 * @param string $method GET or POST.
 * @param string $path Path.
 * @param array $parameters Parameters, with the token and its proof.
 * @return array
 * @throws \App\Core\Social\FacebookException The configured error.
 */
    protected function _send(string $method, string $path, array $parameters): array {
        $request = ['method' => $method, 'path' => $path, 'parameters' => $parameters, 'token' => $parameters['access_token'] ?? null];
        file_put_contents(self::logFile(), json_encode($request) . "\n", FILE_APPEND);
        $error = Configure::read('FakeFacebook.error');
        if (is_array($error)) {
            throw new FacebookException((string)$error[0], (int)($error[1] ?? 0));
        }

        if ($path === '/oauth/access_token') {
            return ['access_token' => isset($parameters['fb_exchange_token']) ? 'long-user-token' : 'short-user-token'];
        }
        if ($path === '/me/accounts') {
            return ['data' => Configure::read('FakeFacebook.pages') ?? [self::PAGE]];
        }
        if ($method === 'POST' && preg_match('#^/(\w+)/feed$#', $path, $match)) {
            return ['id' => $match[1] . '_' . (count(self::requests()) + 500)];
        }

        throw new FacebookException('Unknown path ' . $path);
    }

}
