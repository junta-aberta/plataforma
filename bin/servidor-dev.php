<?php
/**
 * Router do servidor embutido do PHP (só desenvolvimento):
 *
 *   php -S 127.0.0.1:8080 -t public bin/servidor-dev.php
 *
 * Serve os ficheiros existentes em public/ (CSS, JS, fontes, imagens), como faz
 * o Apache com o .htaccess, e passa o resto ao front controller.
 *
 * @license EUPL-1.2
 */

$caminho = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($caminho !== '/' && !str_contains($caminho, '..') && is_file(dirname(__DIR__) . '/public' . $caminho)) {
    return false;
}

require dirname(__DIR__) . '/public/index.php';
