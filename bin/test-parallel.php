<?php
/**
 * Runs the test suite in several PHPUnit processes at once.
 *
 * Usage: php bin/test-parallel.php [--workers=N]
 *
 * Each process (TEST_WORKER=<n>) has its own test database, <DB_TEST_NAME without
 * _test>_w<n>_test (created here when missing, with the charset of the main one), and its
 * own folder, var/tests/worker-<n>/ (tests/bootstrap.php, tests/Http/router.php). The test
 * files are shared out by how long each took in the last run (var/tests/timings.json; the
 * file size the first time), the longest first, each to the process with the least work.
 * The output of each process is in var/tests/worker-<n>/output.log; the failures are
 * printed at the end, and the exit code is 1 if any process failed.
 *
 * @license EUPL-1.2
 */

declare(strict_types=1);

use App\Application;
use Nata\Core\ClassLoader;
use Nata\Database\ConnectionManager;

define('DS', DIRECTORY_SEPARATOR);
define('ROOT', dirname(__DIR__) . DS);
define('APP_DIR', 'src');
define('APP', ROOT . APP_DIR . DS);
define('TMP', ROOT . 'var' . DS . 'tests' . DS . 'tmp' . DS);
define('LOGS', ROOT . 'var' . DS . 'tests' . DS . 'logs' . DS);

require ROOT . 'vendor' . DS . 'autoload.php';
ClassLoader::register();

$options = getopt('', ['workers:']);
$workers = isset($options['workers']) ? max(1, (int)$options['workers']) : 8;
$testsDir = ROOT . 'var' . DS . 'tests' . DS;
$timingsFile = $testsDir . 'timings.json';

(new Application(ROOT . 'config' . DS))->bootstrap();

// The databases of the processes, next to the main test database.
$connection = ConnectionManager::get('test')->getDoctrineConnection();
$baseName = (string)$connection->fetchOne('SELECT DATABASE()');
if (!str_ends_with($baseName, '_test')) {
    fwrite(STDERR, sprintf("A base de dados de testes (%s) tem de acabar em _test.\n", $baseName));
    exit(1);
}
$collation = (string)$connection->fetchOne('SELECT @@collation_database');
$charset = (string)$connection->fetchOne('SELECT @@character_set_database');
$databases = [];
for ($worker = 1; $worker <= $workers; $worker++) {
    $databases[$worker] = substr($baseName, 0, -strlen('_test')) . '_w' . $worker . '_test';
    $connection->executeStatement(sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s', $databases[$worker], $charset, $collation));
}
$connection->close();

// The test files, shared out by their last duration (the longest first).
$timings = is_file($timingsFile) ? (array)json_decode((string)file_get_contents($timingsFile), true) : [];
$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT . 'tests' . DS . 'TestCase', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $entry) {
    if ($entry->isFile() && str_ends_with($entry->getFilename(), 'Test.php')) {
        $relative = str_replace(DS, '/', substr($entry->getPathname(), strlen(ROOT)));
        // Without a timing, a guess from the size: 1 second per 2 KB.
        $files[$relative] = (float)($timings[$relative] ?? $entry->getSize() / 2048);
    }
}
arsort($files);
$loads = array_fill(1, $workers, 0.0);
$assigned = array_fill(1, $workers, []);
foreach ($files as $file => $seconds) {
    $lightest = array_keys($loads, min($loads))[0];
    $assigned[$lightest][] = $file;
    $loads[$lightest] += $seconds;
}

// One PHPUnit configuration per process, with its files.
$configuration = (string)file_get_contents(is_file(ROOT . 'phpunit.xml') ? ROOT . 'phpunit.xml' : ROOT . 'phpunit.xml.dist');
if (!str_contains($configuration, '<testsuites>')) {
    fwrite(STDERR, "Não encontrei o phpunit.xml (nem o phpunit.xml.dist).\n");
    exit(1);
}
$processes = [];
$started = microtime(true);
foreach ($assigned as $worker => $workerFiles) {
    if ($workerFiles === []) {
        continue;
    }
    $workerDir = $testsDir . 'worker-' . $worker . DS;
    if (!is_dir($workerDir)) {
        mkdir($workerDir, 0775, true);
    }
    $fileList = implode('', array_map(fn (string $file): string => '            <file>' . htmlspecialchars(ROOT . str_replace('/', DS, $file)) . "</file>\n", $workerFiles));
    // phpunit.xml with this process's files as the suite, and without <source> (no coverage here).
    $head = substr($configuration, 0, (int)strpos($configuration, '<testsuites>'));
    $head = str_replace('bootstrap="tests/bootstrap.php"', 'bootstrap="' . htmlspecialchars(ROOT . 'tests' . DS . 'bootstrap.php') . '"', $head);
    $workerConfiguration = $head . "<testsuites>\n        <testsuite name=\"worker-" . $worker . "\">\n" . $fileList . "        </testsuite>\n    </testsuites>\n</phpunit>\n";
    file_put_contents($workerDir . 'phpunit.xml', $workerConfiguration);

    $command = [PHP_BINARY, ROOT . 'vendor' . DS . 'phpunit' . DS . 'phpunit' . DS . 'phpunit', '--configuration', $workerDir . 'phpunit.xml', '--log-junit', $workerDir . 'junit.xml', '--no-progress', '--colors=never'];
    $environment = ['TEST_WORKER' => (string)$worker, 'DB_TEST_NAME' => $databases[$worker]] + getenv();
    $descriptors = [0 => ['file', DS === '\\' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $workerDir . 'output.log', 'w'], 2 => ['file', $workerDir . 'output.log', 'a']];
    $process = proc_open($command, $descriptors, $pipes, ROOT, $environment, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        fwrite(STDERR, sprintf("O processo %d não arrancou.\n", $worker));
        exit(1);
    }
    $processes[$worker] = $process;
    printf("Processo %d: %d ficheiros (cerca de %d s)\n", $worker, count($workerFiles), (int)$loads[$worker]);
}

// Wait for all, and collect the result and the durations of each.
$failed = false;
foreach ($processes as $worker => $process) {
    $exitCode = proc_close($process);
    $workerDir = $testsDir . 'worker-' . $worker . DS;
    $output = (string)file_get_contents($workerDir . 'output.log');
    preg_match('/^(OK.*|Tests: .*|ERRORS!|FAILURES!)$/m', $output, $summaryMatch);
    $lines = array_values(array_filter(explode("\n", trim($output))));
    printf("Processo %d: %s\n", $worker, $exitCode === 0 ? trim((string)end($lines)) : 'FALHOU (código ' . $exitCode . ')');
    if ($exitCode !== 0) {
        $failed = true;
        $start = strpos($output, 'There w');
        echo $start !== false ? substr($output, $start) . "\n" : $output . "\n";
    }

    $junit = @simplexml_load_file($workerDir . 'junit.xml');
    if ($junit !== false) {
        foreach ($junit->xpath('//testsuite[@file]') as $suite) {
            $relative = str_replace(DS, '/', substr((string)$suite['file'], strlen(ROOT)));
            $timings[$relative] = round((float)$suite['time'], 2);
        }
    }
}
file_put_contents($timingsFile, json_encode($timings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
printf("Tempo total: %d s\n", (int)(microtime(true) - $started));

exit($failed ? 1 : 0);
