<?php
/**
 * Router of PHP's built-in server for development, never deployed:
 *
 *     php -S 127.0.0.1:8080 -t public bin/dev-server.php
 *
 * Serves the files of public/ as they are and the rest through
 * public/index.php, like the Apache rules of public/.htaccess. A freguesia is
 * reached by its host: http://vale-exemplo.localhost:8080/.
 *
 * Only with APP_ENV=local, and only from this computer, it also offers
 * /__dev/entrar?email=<conta>&next=<caminho>: a page that logs in with the
 * sample account through the normal login form (DEV_PASSWORD of the .env, the
 * password `php bin/nata.php seed` gives the sample accounts in development)
 * and then opens `next`. So a browser without a screen (headless Chrome, for
 * screenshots) can see the pages of a session: the balcão digital, the
 * management.
 *
 * @license EUPL-1.2
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$public = $root . DIRECTORY_SEPARATOR . 'public';
$requestPath = (string)parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($requestPath === '/__dev/entrar') {
    $environment = [];
    foreach (is_file($root . '/.env') ? file($root . '/.env', FILE_IGNORE_NEW_LINES) : [] as $line) {
        if (preg_match('/^(APP_ENV|DEV_PASSWORD)=(.*)$/', $line, $match)) {
            $environment[$match[1]] = trim($match[2], " \"'");
        }
    }
    $isLocalClient = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    if (($environment['APP_ENV'] ?? '') !== 'local' || strlen($environment['DEV_PASSWORD'] ?? '') < 12 || !$isLocalClient) {
        http_response_code(404);
        echo 'Só em desenvolvimento (APP_ENV=local, com DEV_PASSWORD) e a partir deste computador.';

        return true;
    }
    $next = (string)($_GET['next'] ?? '/');
    if (!preg_match('#^/(?![/\\\\])#', $next)) {
        $next = '/';
    }
    $values = json_encode([
        'email' => (string)($_GET['email'] ?? ''),
        'password' => $environment['DEV_PASSWORD'],
        'next' => $next,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-PT"><head><meta charset="utf-8"><title>A entrar…</title></head>
<body><p>A entrar com a conta de teste…</p>
<script>
(async function () {
    var values = {$values};
    var page = await fetch('/entrar', { credentials: 'same-origin' });
    var html = new DOMParser().parseFromString(await page.text(), 'text/html');
    var token = html.querySelector('input[name="_csrfToken"]');
    var body = new URLSearchParams();
    body.append('auth__login[email]', values.email);
    body.append('auth__login[password]', values.password);
    body.append('_csrfToken', token ? token.value : '');
    await fetch('/entrar', { method: 'POST', body: body, credentials: 'same-origin', redirect: 'manual' });
    location.replace(values.next);
}());
</script></body></html>
HTML;

    return true;
}

if ($requestPath !== '/' && !str_contains($requestPath, '..') && is_file($public . str_replace('/', DIRECTORY_SEPARATOR, $requestPath))) {
    $file = $public . str_replace('/', DIRECTORY_SEPARATOR, $requestPath);
    // What Apache does and PHP's server does not: the JavaScript modules of
    // the map with a JavaScript type (browsers refuse a module of another
    // type), and the ranges of the map tiles (PMTiles is read in ranges).
    if (str_ends_with($requestPath, '.mjs')) {
        header('Content-Type: text/javascript');
        readfile($file);

        return true;
    }
    if (str_ends_with($requestPath, '.pmtiles')) {
        $size = (int)filesize($file);
        header('Accept-Ranges: bytes');
        header('Content-Type: application/octet-stream');
        if (preg_match('/^bytes=(\d+)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $range)) {
            $first = (int)$range[1];
            $last = $range[2] === '' ? $size - 1 : min((int)$range[2], $size - 1);
            if ($first > $last) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);

                return true;
            }
            http_response_code(206);
            header(sprintf('Content-Range: bytes %d-%d/%d', $first, $last, $size));
            header('Content-Length: ' . ($last - $first + 1));
            $handle = fopen($file, 'rb');
            fseek($handle, $first);
            echo fread($handle, $last - $first + 1);
            fclose($handle);

            return true;
        }
        header('Content-Length: ' . $size);
        readfile($file);

        return true;
    }

    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $public . DIRECTORY_SEPARATOR . 'index.php';
chdir($public);
require $public . DIRECTORY_SEPARATOR . 'index.php';
