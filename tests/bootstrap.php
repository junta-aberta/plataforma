<?php
/**
 * Arranque dos testes.
 *
 * Carrega a configuração da aplicação (sem despachar um pedido) e aponta todas as
 * tabelas para a ligação 'test' (DB_TEST_NAME, que tem de acabar em _test). O
 * schema é reconstruído a partir das migrações uma vez por execução
 * (TestCase\DatabaseTestCase). Os ficheiros vão para var/tests/.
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

// Os testes HTTP correm sem Apache: o Request do Nata lê os cabeçalhos também de $_SERVER.
if (!function_exists('apache_request_headers')) {
    /**
     * Sem Apache na linha de comandos: o Nata lê os cabeçalhos de $_SERVER.
     *
     * @return array Cabeçalhos.
     */
    function apache_request_headers(): array {
        return [];
    }
}

ClassLoader::register();

$pastaFicheirosTestes = ROOT . 'var' . DS . 'tests' . DS . 'ficheiros' . DS;
foreach ([TMP, TMP . 'cache', TMP . 'sessions', LOGS, $pastaFicheirosTestes . 'privados', $pastaFicheirosTestes . 'public'] as $pasta) {
    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }
}

(new Application(ROOT . 'config' . DS))->bootstrap();

// Os testes nunca tocam na base de desenvolvimento nem na de produção.
Configure::write('debug', true);
Configure::write('Database.config', 'test');
Configure::write('Ficheiros.pastaPrivada', $pastaFicheirosTestes . 'privados');
Configure::write('Ficheiros.pastaPublica', $pastaFicheirosTestes . 'public');
Configure::write('Tenancy.dominioBase', 'junta-aberta.test');

// A base de testes é reconstruída em cada execução (os ids repetem-se): nada em cache sobrevive.
foreach (['default', 'hourly'] as $configuracaoCache) {
    Cache::clear(false, $configuracaoCache);
}

// O handler de erros do bootstrap desenharia páginas; o PHPUnit tem de ver os erros.
restore_error_handler();
restore_exception_handler();
