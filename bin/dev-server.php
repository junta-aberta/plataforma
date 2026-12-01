<?php
/**
 * Router for PHP's built-in server (development only):
 *
 *   php -S 127.0.0.1:8080 -t public bin/dev-server.php
 *
 * Serves the existing files in public/ (CSS, JS, fonts, images), as Apache does
 * with the .htaccess, and hands everything else to the front controller.
 *
 * @license EUPL-1.2
 */

$path = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($path !== '/' && !str_contains($path, '..') && is_file(dirname(__DIR__) . '/public' . $path)) {
    return false;
}

require dirname(__DIR__) . '/public/index.php';
