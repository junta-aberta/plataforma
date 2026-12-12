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
use App\Core\Portability\DataExports;
use App\Core\Portability\ExportRestrictions;
use App\Core\Portability\TenantExport;
use App\Core\Portability\TenantImport;
use App\Core\Tenancy\DemoReset;
use FilesystemIterator;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use TestCase\DatabaseTestCase;
use ZipArchive;

/**
 * A freguesia leaves and comes back the same: the demonstration (every module,
 * with files) is exported by its junta admin, wiped from the installation
 * (every row and every file: a clean installation for that freguesia) and
 * imported; every table and every file is equal, except what the export
 * leaves out on purpose (TenantExport::EXCLUDED_*). The import refuses what it
 * cannot put back as it was.
 */
class TenantExportTest extends DatabaseTestCase {

/**
 * Removes the exports and the files of the freguesias (all of the test's).
 *
 * @return void
 */
    protected function tearDown(): void {
        $this->_removeDirectory((string)Configure::read('Exports.dir'));
        foreach ([FileStorage::privateDir(), FileStorage::publicDir() . 'tenants' . DS] as $root) {
            foreach (glob($root . '*', GLOB_ONLYDIR) ?: [] as $folder) {
                $this->_removeDirectory($folder);
            }
        }
        parent::tearDown();
    }

/**
 * Export, wipe, import: the same data and the same files.
 *
 * @return void
 */
    public function testExportAndImportGiveTheSameFreguesia(): void {
        $tenant = $this->_seed();
        $tenantId = (int)$tenant->id;
        $admin = $this->withTenant($tenant, fn () => TableRegistry::get('Auth.Users')->find()->where(['Users.email' => 'presidente@vale-exemplo.example'])->first());
        $this->withTenant($tenant, fn () => TableRegistry::get('Auth.Users')->updateAll(['password_hash' => password_hash('uma palavra-passe longa', PASSWORD_DEFAULT)], ['id' => (int)$admin->id]));

        $zip = $this->withTenant($tenant, function () use ($admin) {
            $export = DataExports::request($admin);
            $this->assertStringContainsString('pronta', (string)DataExports::runPending());
            $export = TableRegistry::get('Portability.DataExports')->get($export->id);
            $this->assertSame('ready', $export->status);
            $this->assertGreaterThan(0, (int)$export->files_count);

            return DataExports::path($export);
        });
        $this->assertNotNull($zip);
        $this->assertTrue(TableRegistry::get('Audit.AuditLog')->exists(['AuditLog.action' => 'tenant.export_requested', 'AuditLog.tenant_id' => $tenantId]));

        $archive = new ZipArchive();
        $this->assertTrue($archive->open($zip));
        $manifest = json_decode((string)$archive->getFromName('manifesto.json'), true);
        $readme = (string)$archive->getFromName('LEIA-ME.md');
        $archive->close();
        $this->assertSame(TenantExport::FORMAT, $manifest['formato']);
        $this->assertArrayHasKey('news_items', $manifest['tabelas']);
        $this->assertArrayNotHasKey('data_exports', $manifest['tabelas']);
        $this->assertStringContainsString('# Exportação dos dados: Freguesia de Vale Exemplo', $readme);
        $this->assertStringContainsString('tenant_import', $readme);

        $before = $this->_snapshot($tenantId);
        $this->assertGreaterThan(20, count(array_filter($before['tables'])), 'The demonstration fills most tables.');
        $this->assertNotEmpty($before['files']);
        $copy = TMP . 'exportacao-' . bin2hex(random_bytes(4)) . '.zip';
        copy($zip, $copy);

        try {
            $this->_wipe($tenantId);
            $this->assertSame(['tenant' => [], 'tables' => array_fill_keys(array_keys($before['tables']), []), 'files' => []], $this->_snapshot($tenantId), 'Nothing of the freguesia is left.');

            $result = TenantImport::import($copy, null, $this->_authorization());
            $this->assertSame($tenantId, $result['tenant_id']);
            $this->assertSame(count($before['files']), $result['files']);

            $after = $this->_snapshot($tenantId);
            $this->assertSame($before['tenant'], $after['tenant']);
            foreach ($before['tables'] as $table => $rows) {
                $this->assertSame($rows, $after['tables'][$table], 'Table ' . $table);
            }
            $this->assertSame($before['files'], $after['files']);
            $this->assertSame(0, (int)DemoReset::connection()->fetchOne('SELECT COUNT(*) FROM users WHERE tenant_id = ? AND password_hash IS NOT NULL', [$tenantId]), 'The passwords never leave the installation.');
            $this->assertTrue(TableRegistry::get('Audit.AuditLog')->exists(['AuditLog.action' => 'tenancy.tenant_imported']));

            // The same export again: the freguesia exists, nothing is written.
            try {
                TenantImport::import($copy, null, $this->_authorization());
                $this->fail('The same freguesia was imported twice.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('Já existe nesta instalação uma freguesia', $exception->getMessage());
            }
        } finally {
            unlink($copy);
        }
    }

/**
 * Asked by an account without the permissions of the acao social and of the
 * whistleblowing channel: those tables stay out, with the reason in the
 * manifest and in LEIA-ME.md, and the import puts the rest back with them
 * empty.
 *
 * @return void
 */
    public function testSensitiveTablesNeedThePermission(): void {
        $tenant = $this->_seed();
        $tenantId = (int)$tenant->id;
        $sensitive = ['acao_social_households', 'acao_social_supports', 'acao_social_contacts', 'whistleblowing_reports', 'whistleblowing_messages'];
        $zip = $this->withTenant($tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save(['email' => 'outra.admin@vale-exemplo.example', 'name' => 'Outra administradora', 'active' => 1]);
            $this->assertSame(['Os processos da ação social (agregados, apoios e contactos)', 'As denúncias do canal de denúncia e as suas mensagens'], ExportRestrictions::missingLabels((int)$account->id));
            DataExports::request($account);
            DataExports::runPending();

            return DataExports::path(TableRegistry::get('Portability.DataExports')->find()->first());
        });
        $this->assertNotNull($zip);
        $this->assertGreaterThan(0, (int)DemoReset::connection()->fetchOne('SELECT COUNT(*) FROM acao_social_households WHERE tenant_id = ?', [$tenantId]), 'The demonstration has processes of the acao social.');

        $archive = new ZipArchive();
        $this->assertTrue($archive->open($zip));
        $manifest = json_decode((string)$archive->getFromName('manifesto.json'), true);
        $readme = (string)$archive->getFromName('LEIA-ME.md');
        $this->assertFalse($archive->getFromName('dados/acao_social_households.jsonl'));
        $archive->close();
        foreach ($sensitive as $table) {
            $this->assertArrayNotHasKey($table, $manifest['tabelas'], $table);
            $this->assertStringContainsString('só entram na exportação pedida por quem tem a permissão', (string)$manifest['tabelas_excluidas'][$table]);
        }
        $this->assertArrayHasKey('news_items', $manifest['tabelas']);
        $this->assertStringContainsString('As denúncias do canal de denúncia', $readme);

        $copy = TMP . 'exportacao-' . bin2hex(random_bytes(4)) . '.zip';
        copy($zip, $copy);
        try {
            $this->_wipe($tenantId);
            TenantImport::import($copy, null, $this->_authorization());
        } finally {
            unlink($copy);
        }
        $connection = DemoReset::connection();
        $this->assertGreaterThan(0, (int)$connection->fetchOne('SELECT COUNT(*) FROM news_items WHERE tenant_id = ?', [$tenantId]));
        foreach ($sensitive as $table) {
            $this->assertSame(0, (int)$connection->fetchOne('SELECT COUNT(*) FROM `' . $table . '` WHERE tenant_id = ?', [$tenantId]), $table);
        }
    }

/**
 * Another version, a changed file or a path outside the freguesia: refused
 * before anything is written.
 *
 * @return void
 */
    public function testRefusesWhatItCannotPutBack(): void {
        $tenant = $this->createTenant('saida');
        $tenantId = (int)$tenant->id;
        $admin = $this->withTenant($tenant, fn () => TableRegistry::get('Auth.Users')->save(['email' => 'admin@saida.example', 'name' => 'Administradora', 'active' => 1]));
        $zip = $this->withTenant($tenant, function () use ($admin) {
            DataExports::request($admin);
            DataExports::runPending();

            return DataExports::path(TableRegistry::get('Portability.DataExports')->find()->first());
        });
        $this->_wipe($tenantId);

        $cases = [
            'another version' => [fn (array $manifest) => ['migracoes' => array_slice($manifest['migracoes'], 1)] + $manifest, null, 'outra versão da Junta Aberta'],
            'another format' => [fn (array $manifest) => ['versao_formato' => 99] + $manifest, null, 'Versão do formato desconhecida'],
            'a changed table' => [fn (array $manifest) => $manifest, ['dados/users.jsonl', '{"id":1}' . "\n"], 'está estragado ou foi alterado'],
            'a path outside' => [fn (array $manifest) => ['ficheiros' => [['ficheiro' => 'ficheiros/publico/tenants/999/x.png', 'sha256' => 'x']]] + $manifest, null, 'fora das pastas da freguesia'],
            'a path going up' => [fn (array $manifest) => ['ficheiros' => [['ficheiro' => 'ficheiros/privado/' . $manifest['freguesia']['id'] . '/../x', 'sha256' => 'x']]] + $manifest, null, 'fora das pastas da freguesia'],
        ];
        foreach ($cases as $case => [$change, $entry, $message]) {
            $copy = TMP . 'exportacao-' . bin2hex(random_bytes(4)) . '.zip';
            copy($zip, $copy);
            $archive = new ZipArchive();
            $archive->open($copy);
            $manifest = json_decode((string)$archive->getFromName('manifesto.json'), true);
            $archive->addFromString('manifesto.json', json_encode($change($manifest)));
            if ($entry !== null) {
                $archive->addFromString($entry[0], $entry[1]);
            }
            $archive->close();
            try {
                TenantImport::import($copy, null, $this->_authorization());
                $this->fail('Imported with ' . $case);
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($message, $exception->getMessage(), $case);
            } finally {
                unlink($copy);
            }
            $this->assertFalse(TableRegistry::get('Tenancy.Tenants')->exists(['Tenants.id' => $tenantId]), $case);
        }

        // As it was, into another domain.
        $copy = TMP . 'exportacao-' . bin2hex(random_bytes(4)) . '.zip';
        copy($zip, $copy);
        $result = TenantImport::import($copy, 'junta.saida.example', $this->_authorization());
        unlink($copy);
        $this->assertSame('junta.saida.example', TableRegistry::get('Tenancy.Tenants')->get($result['tenant_id'])->domain);
    }

/**
 * Seeds the demonstration (every module, with files).
 *
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 */
    private function _seed() {
        $io = new Io(new Output('php://memory'), new Output('php://memory'));
        $this->assertSame(0, (new Seed())->execute(new Arguments([], [], ['file']), $io));

        return TableRegistry::get('Tenancy.Tenants')->activeBySlug('vale-exemplo');
    }

/**
 * Everything of a freguesia: its row, the rows of every table of the export
 * (as exported: JSON decoded, password hashes and audit ids out) and every
 * file with its SHA-256.
 *
 * @param int $tenantId Freguesia.
 * @return array{tenant: array, tables: array<string, array>, files: array<string, string>}
 */
    private function _snapshot(int $tenantId): array {
        $connection = DemoReset::connection();
        $tenant = $connection->fetchAssociative('SELECT * FROM tenants WHERE id = ?', [$tenantId]);
        $tables = [];
        foreach (TenantExport::tables($connection) as $table) {
            $columns = TenantExport::columns($connection, $table);
            $rows = [];
            foreach ($connection->fetchAllAssociative('SELECT * FROM `' . $table . '` WHERE tenant_id = ? ORDER BY id', [$tenantId]) as $row) {
                $row = TenantExport::typedRow($row, $columns);
                unset($row['password_hash']);
                if ($table === 'audit_log') {
                    unset($row['id']);
                }
                $rows[] = $row;
            }
            $tables[$table] = $rows;
        }
        $files = [];
        foreach (TenantExport::files($connection, $tenantId) as $file) {
            $files[$file['store'] . '/' . $file['key']] = hash_file('sha256', (string)$file['local']);
        }
        ksort($files);

        return ['tenant' => $tenant === false ? [] : TenantExport::typedRow($tenant, TenantExport::columns($connection, 'tenants')), 'tables' => $tables, 'files' => $files];
    }

/**
 * Removes every row and every file of a freguesia, as if it never existed.
 *
 * @param int $tenantId Freguesia.
 * @return void
 */
    private function _wipe(int $tenantId): void {
        $connection = DemoReset::connection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $tables = $connection->fetchFirstColumn('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = ?', ['tenant_id']);
            foreach ($tables as $table) {
                $connection->executeStatement('DELETE FROM `' . $table . '` WHERE tenant_id = ?', [$tenantId]);
            }
            $connection->executeStatement('DELETE FROM tenants WHERE id = ?', [$tenantId]);
        } finally {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }
        $this->_removeDirectory(FileStorage::privateDir() . $tenantId);
        $this->_removeDirectory(FileStorage::publicDir() . 'tenants' . DS . $tenantId);
    }

/**
 * Global authorization of a console command.
 *
 * @return \App\Core\Auth\GlobalAuthorization
 */
    private function _authorization(): GlobalAuthorization {
        return GlobalAuthorization::forConsole(new ConsoleCommand());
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
