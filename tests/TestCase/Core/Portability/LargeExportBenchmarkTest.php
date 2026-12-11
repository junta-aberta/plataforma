<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Portability;

use App\Command\App as ConsoleCommand;
use App\Command\Seed;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Files\FileStorage;
use App\Core\Portability\TenantExport;
use App\Core\Portability\TenantImport;
use App\Core\Tenancy\DemoReset;
use FilesystemIterator;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use TestCase\DatabaseTestCase;

/**
 * Export and import of a large freguesia (the demonstration plus
 * EXPORT_BENCHMARK_ROWS audit entries, a tenth of that in news and
 * EXPORT_BENCHMARK_FILES private documents of 512 KB): time and peak memory,
 * printed. Only with EXPORT_BENCHMARK=1 (it writes gigabytes):
 * `EXPORT_BENCHMARK=1 vendor/bin/phpunit tests/TestCase/Core/Portability/LargeExportBenchmarkTest.php`.
 */
class LargeExportBenchmarkTest extends DatabaseTestCase {

/**
 * Export, wipe and import a large freguesia; the memory stays flat.
 *
 * @return void
 */
    public function testLargeFreguesia(): void {
        if (getenv('EXPORT_BENCHMARK') !== '1') {
            $this->markTestSkipped('Only with EXPORT_BENCHMARK=1.');
        }
        $auditRows = (int)(getenv('EXPORT_BENCHMARK_ROWS') ?: 300000);
        $fileCount = (int)(getenv('EXPORT_BENCHMARK_FILES') ?: 3000);

        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new Seed())->execute(new Arguments([], [], ['file']), $io));
        $tenantId = (int)TableRegistry::get('Tenancy.Tenants')->activeBySlug('vale-exemplo')->id;
        $connection = DemoReset::connection();

        $started = microtime(true);
        $this->_fill($connection, 'audit_log', ['tenant_id', 'action', 'actor_type', 'actor_id', 'reason', 'details', 'created'], $auditRows, fn (int $index) => [
            $tenantId, 'auth.login', 'user', (string)($index % 40 + 1), '', json_encode(['ip_hmac' => md5((string)$index)]), gmdate('Y-m-d H:i:s', 1767225600 + $index * 60),
        ]);
        $body = '<p>' . str_repeat('A junta de freguesia informa que os trabalhos decorrem conforme previsto. ', 25) . '</p>';
        $this->_fill($connection, 'news_items', ['tenant_id', 'title', 'slug', 'body', 'status', 'published_at', 'created', 'updated'], intdiv($auditRows, 10), fn (int $index) => [
            $tenantId, 'Notícia de arquivo ' . $index, 'noticia-de-arquivo-' . $index, $body, 'published', '2020-01-01 09:00:00', '2020-01-01 09:00:00', '2020-01-01 09:00:00',
        ]);
        $folder = FileStorage::privateDir() . $tenantId . DS . 'documents' . DS;
        if (!is_dir($folder)) {
            mkdir($folder, 0770, true);
        }
        $this->_fill($connection, 'files', ['tenant_id', 'uuid', 'category', 'name', 'mime', 'size', 'store', 'path', 'created'], $fileCount, function (int $index) use ($tenantId, $folder) {
            $uuid = sprintf('00000000-0000-4000-8000-%012d', $index);
            file_put_contents($folder . $uuid, random_bytes(524288));

            return [$tenantId, $uuid, 'documents', 'Documento ' . $index . '.pdf', 'application/pdf', 524288, 'private', $tenantId . '/documents/' . $uuid, '2020-01-01 09:00:00'];
        });
        $this->_report(sprintf('Dados de teste: %d linhas de auditoria, %d notícias, %d ficheiros de 512 KB (%.1f s)', $auditRows, intdiv($auditRows, 10), $fileCount, microtime(true) - $started));

        $zip = TMP . 'exportacao-grande.zip';
        memory_reset_peak_usage();
        $started = microtime(true);
        $result = TenantExport::build($tenantId, $zip, time());
        $this->_report(sprintf('Exportação: %d linhas, %d ficheiros, ZIP de %.0f MB, %.1f s, pico de memória %.0f MB', $result['rows'], $result['files'], filesize($zip) / 1048576, microtime(true) - $started, memory_get_peak_usage() / 1048576));
        $this->assertGreaterThan($auditRows, $result['rows']);
        $this->assertGreaterThanOrEqual($fileCount, $result['files']);

        try {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($connection->fetchFirstColumn('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = ?', ['tenant_id']) as $table) {
                $connection->executeStatement('DELETE FROM `' . $table . '` WHERE tenant_id = ?', [$tenantId]);
            }
            $connection->executeStatement('DELETE FROM tenants WHERE id = ?', [$tenantId]);
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
            $this->_removeDirectory(FileStorage::privateDir() . $tenantId);
            $this->_removeDirectory(FileStorage::publicDir() . 'tenants' . DS . $tenantId);

            memory_reset_peak_usage();
            $started = microtime(true);
            $imported = TenantImport::import($zip, null, GlobalAuthorization::forConsole(new ConsoleCommand()));
            $this->_report(sprintf('Importação: %d linhas, %d ficheiros, %.1f s, pico de memória %.0f MB', $imported['rows'], $imported['files'], microtime(true) - $started, memory_get_peak_usage() / 1048576));
            $this->assertSame($result['files'], $imported['files']);
            $this->assertGreaterThanOrEqual($auditRows, (int)$connection->fetchOne('SELECT COUNT(*) FROM audit_log WHERE tenant_id = ? AND action = ?', [$tenantId, 'auth.login']));
        } finally {
            unlink($zip);
            $this->_removeDirectory(FileStorage::privateDir() . $tenantId);
            $this->_removeDirectory(FileStorage::publicDir() . 'tenants' . DS . $tenantId);
        }
    }

/**
 * Inserts rows in batches of 1000.
 *
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param string $table Table.
 * @param array<int, string> $columns Columns.
 * @param int $count Rows.
 * @param callable $row Index => values.
 * @return void
 */
    private function _fill($connection, string $table, array $columns, int $count, callable $row): void {
        $placeholders = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        for ($first = 0; $first < $count; $first += 1000) {
            $values = [];
            $last = min($count, $first + 1000);
            for ($index = $first; $index < $last; $index++) {
                array_push($values, ...$row($index));
            }
            $connection->executeStatement(
                'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES ' . implode(', ', array_fill(0, $last - $first, $placeholders)),
                $values
            );
        }
    }

/**
 * Prints a line of the measurement.
 *
 * @param string $line Line.
 * @return void
 */
    private function _report(string $line): void {
        fwrite(STDOUT, PHP_EOL . $line);
    }

/**
 * Removes a folder and what is in it.
 *
 * @param string $directory Folder.
 * @return void
 */
    private function _removeDirectory(string $directory): void {
        if (!is_dir($directory)) {
            return;
        }
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($entries as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                rmdir($entry->getPathname());
            } else {
                unlink($entry->getPathname());
            }
        }
        rmdir($directory);
    }

}
