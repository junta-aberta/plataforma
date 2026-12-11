<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Portability;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Files\FileStorage;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\DemoReset;
use Doctrine\DBAL\Connection;
use Generator;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Puts an export (TenantExport) back in an installation of the same version
 * (the same migrations), with the same ids: the freguesia comes back as it
 * was, its numbers, addresses and file paths included. Refuses, before
 * writing anything, another format, another version, a freguesia (id, slug or
 * domain) or a row id that already exists, a damaged file (SHA-256) and a path
 * outside the freguesia's folders. Writes the files first and then every row
 * in one transaction; a failure deletes the files it wrote. The audit_log
 * entries get new ids (the installation has its own).
 *
 * The messages of the refusals are for the operator (console, pt-PT).
 */
final class TenantImport {

/**
 * Rows per INSERT.
 *
 * @var int
 */
    private const BATCH = 200;

/**
 * Ids checked per query.
 *
 * @var int
 */
    private const ID_BATCH = 1000;

/**
 * Tables whose rows get a new id (the installation's own sequence).
 *
 * @var array<int, string>
 */
    private const NEW_IDS = ['audit_log'];

/**
 * Imports an export.
 *
 * @param string $zipPath The export.
 * @param string|null $domain Another domain for the freguesia (null: the one in the export).
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who imports (recorded).
 * @return array{tenant_id: int, slug: string, domain: string, rows: int, files: int}
 * @throws \InvalidArgumentException The export cannot be imported here (the reason, in pt-PT).
 * @throws \Throwable A failure while writing (nothing stays).
 */
    public static function import(string $zipPath, ?string $domain, GlobalAuthorization $authorization): array {
        $zip = new ZipArchive();
        if (!is_file($zipPath) || $zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Não é possível abrir o ficheiro: ' . $zipPath);
        }
        try {
            $connection = DemoReset::connection();
            $manifest = self::_manifest($zip);
            $tenant = self::_tenant($zip, $manifest, $connection, $domain);
            $tenantId = (int)$tenant['id'];
            $tables = self::_tables($zip, $manifest, $connection, $tenantId);
            $files = self::_files($manifest, $tenantId);
            self::_checkIds($zip, $tables, $connection);

            $auditId = AuditLogger::record('tenancy.tenant_imported', $authorization, 'Freguesia importada de uma exportação: ' . $tenant['slug'], null);
            $written = [];
            $operations = [];
            try {
                foreach ($files as $file) {
                    self::_writeFile($zip, $file);
                    $written[] = $file;
                }
                $rows = self::_writeRows($zip, $connection, $tenant, $manifest, $tables);
                $operations = ['insert tenant ' . $tenantId, 'insert ' . $rows . ' rows', 'write ' . count($written) . ' files'];
            } catch (Throwable $throwable) {
                foreach ($written as $file) {
                    self::_deleteFile($file);
                }
                AuditLogger::finish($auditId, $operations, $throwable);

                throw $throwable;
            }
            AuditLogger::finish($auditId, $operations);
        } finally {
            $zip->close();
        }

        return ['tenant_id' => $tenantId, 'slug' => (string)$tenant['slug'], 'domain' => (string)$tenant['domain'], 'rows' => $rows, 'files' => count($written)];
    }

/**
 * Reads and checks the manifest.
 *
 * @param \ZipArchive $zip The export.
 * @return array<string, mixed>
 * @throws \InvalidArgumentException Not an export of this format.
 */
    private static function _manifest(ZipArchive $zip): array {
        $manifest = json_decode((string)$zip->getFromName('manifesto.json'), true);
        if (!is_array($manifest) || ($manifest['formato'] ?? null) !== TenantExport::FORMAT) {
            throw new InvalidArgumentException('Não é uma exportação da Junta Aberta (falta o manifesto.json).');
        }
        if (($manifest['versao_formato'] ?? null) !== TenantExport::FORMAT_VERSION) {
            throw new InvalidArgumentException(sprintf('Versão do formato desconhecida: %s (esta instalação lê a %d).', json_encode($manifest['versao_formato'] ?? null), TenantExport::FORMAT_VERSION));
        }

        return $manifest;
    }

/**
 * Reads the freguesia, with the version and whether it is free here.
 *
 * @param \ZipArchive $zip The export.
 * @param array<string, mixed> $manifest Manifest.
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param string|null $domain Another domain.
 * @return array<string, mixed> The row of the freguesia.
 * @throws \InvalidArgumentException Another version, or the freguesia exists.
 */
    private static function _tenant(ZipArchive $zip, array $manifest, Connection $connection, ?string $domain): array {
        $here = TenantExport::migrations();
        $there = array_map('strval', (array)($manifest['migracoes'] ?? []));
        if ($here !== $there) {
            $missing = array_values(array_diff($there, $here));
            $extra = array_values(array_diff($here, $there));
            throw new InvalidArgumentException(sprintf(
                'A exportação é de outra versão da Junta Aberta. Atualize as duas instalações para a mesma versão. Migrações que faltam aqui: %s. Migrações que a exportação não tem: %s.',
                $missing === [] ? 'nenhuma' : implode(', ', $missing),
                $extra === [] ? 'nenhuma' : implode(', ', $extra)
            ));
        }
        $tenant = json_decode((string)$zip->getFromName('freguesia.json'), true);
        if (!is_array($tenant) || !isset($tenant['id'], $tenant['slug'], $tenant['domain'])) {
            throw new InvalidArgumentException('Falta o freguesia.json, ou está incompleto.');
        }
        self::_checkColumns('tenants', array_column((array)($manifest['freguesia_colunas'] ?? []), 'nome'), array_keys(TenantExport::columns($connection, 'tenants')));
        if ($domain !== null) {
            $domain = strtolower(trim($domain));
            if (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $domain)) {
                throw new InvalidArgumentException('Domínio inválido: ' . $domain);
            }
            $tenant['domain'] = $domain;
        }
        $taken = $connection->fetchAssociative(
            'SELECT id, slug, domain FROM `tenants` WHERE id = ? OR slug = ? OR domain = ? LIMIT 1',
            [(int)$tenant['id'], (string)$tenant['slug'], (string)$tenant['domain']]
        );
        if ($taken !== false) {
            throw new InvalidArgumentException(sprintf(
                'Já existe nesta instalação uma freguesia com o mesmo número (%d), identificador (%s) ou domínio (%s): a importação é para uma instalação onde a freguesia ainda não existe.',
                (int)$tenant['id'],
                (string)$tenant['slug'],
                (string)$tenant['domain']
            ));
        }

        return $tenant;
    }

/**
 * The tables of the export, checked against this installation and their file.
 *
 * @param \ZipArchive $zip The export.
 * @param array<string, mixed> $manifest Manifest.
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param int $tenantId Freguesia.
 * @return array<string, array{entry: string, columns: array<string, array{name: string, type: string, nullable: bool}>}>
 * @throws \InvalidArgumentException A table unknown here, other columns or a damaged file.
 */
    private static function _tables(ZipArchive $zip, array $manifest, Connection $connection, int $tenantId): array {
        $known = TenantExport::tables($connection);
        $tables = [];
        foreach ((array)($manifest['tabelas'] ?? []) as $table => $info) {
            $table = (string)$table;
            if (!in_array($table, $known, true)) {
                throw new InvalidArgumentException('Tabela desconhecida nesta instalação: ' . $table);
            }
            $columns = TenantExport::columns($connection, $table);
            foreach (array_keys(TenantExport::EXCLUDED_COLUMNS[$table] ?? []) as $excluded) {
                unset($columns[$excluded]);
            }
            self::_checkColumns($table, array_column((array)$info['colunas'], 'nome'), array_keys($columns));
            $entry = 'dados/' . $table . '.jsonl';
            if (self::_hash($zip, $entry) !== ($info['sha256'] ?? null)) {
                throw new InvalidArgumentException('O ficheiro ' . $entry . ' está estragado ou foi alterado (SHA-256).');
            }
            $tables[$table] = ['entry' => $entry, 'columns' => $columns];
        }
        // A table the export says it left out (sensitive data without the
        // permission, ExportRestrictions) comes empty.
        $missing = array_diff($known, array_keys($tables), array_keys((array)($manifest['tabelas_excluidas'] ?? [])));
        if ($missing !== []) {
            throw new InvalidArgumentException('Faltam tabelas na exportação: ' . implode(', ', $missing));
        }

        return $tables;
    }

/**
 * The files of the export, each checked: its entry, store and key inside the
 * freguesia's folders, and where it goes.
 *
 * @param array<string, mixed> $manifest Manifest.
 * @param int $tenantId Freguesia.
 * @return array<int, array{entry: string, store: string, key: string, sha256: string, disk: bool}>
 * @throws \InvalidArgumentException A path outside the freguesia, or a file already there.
 */
    private static function _files(array $manifest, int $tenantId): array {
        $files = [];
        foreach ((array)($manifest['ficheiros'] ?? []) as $info) {
            $entry = (string)($info['ficheiro'] ?? '');
            if (!preg_match('#^ficheiros/(publico|privado)/(.+)$#', $entry, $match)) {
                throw new InvalidArgumentException('Ficheiro fora do sítio: ' . $entry);
            }
            $store = $match[1] === 'publico' ? FileStorage::PUBLIC : FileStorage::PRIVATE;
            $key = $match[2];
            $prefix = ($store === FileStorage::PUBLIC ? 'tenants/' : '') . $tenantId . '/';
            if (!str_starts_with($key, $prefix) || preg_match('#(^|/)\.\.?(/|$)|\\\\|//#', $key)) {
                throw new InvalidArgumentException('Ficheiro fora das pastas da freguesia: ' . $entry);
            }
            $disk = $store === FileStorage::PUBLIC
                && (str_starts_with($key, $prefix . 'uploads/') || str_starts_with($key, $prefix . StreetMap::TILES_FOLDER . '/'));
            $file = ['entry' => $entry, 'store' => $store, 'key' => $key, 'sha256' => (string)($info['sha256'] ?? ''), 'disk' => $disk];
            if (($disk || FileStorage::isLocal($store)) && file_exists(self::_localPath($file))) {
                throw new InvalidArgumentException('O ficheiro já existe nesta instalação: ' . $store . '/' . $key);
            }
            $files[] = $file;
        }

        return $files;
    }

/**
 * Refuses the export when a row id is already used here.
 *
 * @param \ZipArchive $zip The export.
 * @param array<string, array{entry: string, columns: array}> $tables Tables.
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @return void
 * @throws \InvalidArgumentException An id is taken.
 */
    private static function _checkIds(ZipArchive $zip, array $tables, Connection $connection): void {
        foreach ($tables as $table => $info) {
            if (in_array($table, self::NEW_IDS, true)) {
                continue;
            }
            $ids = [];
            $check = function () use (&$ids, $table, $connection): void {
                if ($ids === []) {
                    return;
                }
                $taken = $connection->fetchOne('SELECT id FROM `' . $table . '` WHERE id IN (' . implode(',', $ids) . ') LIMIT 1');
                if ($taken !== false) {
                    throw new InvalidArgumentException(sprintf('A tabela %s desta instalação já tem a linha %d: a importação é para uma instalação onde estes dados ainda não existem.', $table, (int)$taken));
                }
                $ids = [];
            };
            foreach (self::_rows($zip, $info['entry']) as $row) {
                $ids[] = (int)$row['id'];
                if (count($ids) === self::ID_BATCH) {
                    $check();
                }
            }
            $check();
        }
    }

/**
 * Writes the freguesia and every row, in one transaction.
 *
 * @param \ZipArchive $zip The export.
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param array<string, mixed> $tenant The freguesia.
 * @param array<string, mixed> $manifest Manifest.
 * @param array<string, array{entry: string, columns: array<string, array{name: string, type: string, nullable: bool}>}> $tables Tables.
 * @return int Rows written (the freguesia included).
 * @throws \Throwable A failure (rolled back).
 */
    private static function _writeRows(ZipArchive $zip, Connection $connection, array $tenant, array $manifest, array $tables): int {
        $count = 0;
        $connection->beginTransaction();
        // The rows come from a consistent database, in table order: the keys are checked by the source.
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            self::_insert($connection, 'tenants', TenantExport::columns($connection, 'tenants'), [$tenant], false);
            $count++;
            foreach ($tables as $table => $info) {
                $batch = [];
                foreach (self::_rows($zip, $info['entry']) as $row) {
                    $batch[] = $row;
                    if (count($batch) === self::BATCH) {
                        $count += self::_insert($connection, $table, $info['columns'], $batch, in_array($table, self::NEW_IDS, true));
                        $batch = [];
                    }
                }
                if ($batch !== []) {
                    $count += self::_insert($connection, $table, $info['columns'], $batch, in_array($table, self::NEW_IDS, true));
                }
            }
            $connection->commit();
        } catch (Throwable $throwable) {
            $connection->rollBack();

            throw $throwable;
        } finally {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }

        return $count;
    }

/**
 * Inserts rows of a table.
 *
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param string $table Table.
 * @param array<string, array{name: string, type: string, nullable: bool}> $columns Columns of the table here.
 * @param array<int, array<string, mixed>> $rows Rows of the export.
 * @param bool $newIds Leave the id out (a new one).
 * @return int Rows inserted.
 */
    private static function _insert(Connection $connection, string $table, array $columns, array $rows, bool $newIds): int {
        $names = array_values(array_filter(array_keys($rows[0]), fn (string $name) => isset($columns[$name]) && !($newIds && $name === 'id')));
        $placeholders = '(' . implode(', ', array_fill(0, count($names), '?')) . ')';
        $values = [];
        foreach ($rows as $row) {
            foreach ($names as $name) {
                $value = $row[$name] ?? null;
                if ($value !== null && $columns[$name]['type'] === 'json') {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
                }
                $values[] = $value;
            }
        }
        $connection->executeStatement(
            'INSERT INTO `' . $table . '` (' . implode(', ', array_map(fn (string $name) => '`' . $name . '`', $names)) . ') VALUES '
            . implode(', ', array_fill(0, count($rows), $placeholders)),
            $values
        );

        return count($rows);
    }

/**
 * The rows of a data file, one at a time.
 *
 * @param \ZipArchive $zip The export.
 * @param string $entry Data file.
 * @return \Generator<int, array<string, mixed>>
 * @throws \InvalidArgumentException A line that is not a JSON object.
 */
    private static function _rows(ZipArchive $zip, string $entry): Generator {
        $stream = $zip->getStream($entry);
        if ($stream === false) {
            throw new InvalidArgumentException('Falta o ficheiro ' . $entry);
        }
        try {
            $line = 0;
            while (($text = fgets($stream)) !== false) {
                $line++;
                if (trim($text) === '') {
                    continue;
                }
                $row = json_decode($text, true);
                if (!is_array($row) || !isset($row['id'])) {
                    throw new InvalidArgumentException(sprintf('%s, linha %d: não é um registo.', $entry, $line));
                }
                yield $row;
            }
        } finally {
            fclose($stream);
        }
    }

/**
 * Writes a file of the export to its store, checking its SHA-256.
 *
 * @param \ZipArchive $zip The export.
 * @param array{entry: string, store: string, key: string, sha256: string, disk: bool} $file File.
 * @return void
 * @throws \RuntimeException A damaged file, or one that cannot be written.
 */
    private static function _writeFile(ZipArchive $zip, array $file): void {
        $stream = $zip->getStream($file['entry']);
        if ($stream === false) {
            throw new RuntimeException('Missing file in the export: ' . $file['entry']);
        }
        try {
            if ($file['disk'] || FileStorage::isLocal($file['store'])) {
                $target = self::_localPath($file);
                if (!is_dir(dirname($target))) {
                    mkdir(dirname($target), 0770, true);
                }
                $handle = fopen($target, 'xb');
                if ($handle === false) {
                    throw new RuntimeException('Cannot write ' . $target);
                }
                $context = hash_init('sha256');
                while (!feof($stream)) {
                    $chunk = (string)fread($stream, 1048576);
                    hash_update($context, $chunk);
                    fwrite($handle, $chunk);
                }
                fclose($handle);
                $hash = hash_final($context);
            } else {
                $contents = (string)stream_get_contents($stream);
                $hash = hash('sha256', $contents);
                if ($hash === $file['sha256']) {
                    FileStorage::putKey($contents, $file['key'], $file['store']);
                }
            }
        } finally {
            fclose($stream);
        }
        if ($hash !== $file['sha256']) {
            if ($file['disk'] || FileStorage::isLocal($file['store'])) {
                unlink(self::_localPath($file));
            }
            throw new RuntimeException('Damaged file in the export (SHA-256): ' . $file['entry']);
        }
    }

/**
 * Deletes a file written by an import that failed.
 *
 * @param array{entry: string, store: string, key: string, sha256: string, disk: bool} $file File.
 * @return void
 */
    private static function _deleteFile(array $file): void {
        if ($file['disk'] || FileStorage::isLocal($file['store'])) {
            $path = self::_localPath($file);
            if (is_file($path)) {
                unlink($path);
            }

            return;
        }
        FileStorage::deleteKey($file['key'], $file['store']);
    }

/**
 * Where a file goes on the local disk.
 *
 * @param array{store: string, key: string} $file File.
 * @return string
 */
    private static function _localPath(array $file): string {
        $root = $file['store'] === FileStorage::PUBLIC ? FileStorage::publicDir() : FileStorage::privateDir();

        return $root . str_replace('/', DS, $file['key']);
    }

/**
 * SHA-256 of an entry of the ZIP, read in pieces.
 *
 * @param \ZipArchive $zip The export.
 * @param string $entry Entry.
 * @return string|null Null when it is missing.
 */
    private static function _hash(ZipArchive $zip, string $entry): ?string {
        $stream = $zip->getStream($entry);
        if ($stream === false) {
            return null;
        }
        $context = hash_init('sha256');
        while (!feof($stream)) {
            hash_update($context, (string)fread($stream, 1048576));
        }
        fclose($stream);

        return hash_final($context);
    }

/**
 * Refuses columns that are not the ones of this installation.
 *
 * @param string $table Table.
 * @param array<int, string> $there Columns of the export.
 * @param array<int, string> $here Columns here.
 * @return void
 * @throws \InvalidArgumentException Other columns.
 */
    private static function _checkColumns(string $table, array $there, array $here): void {
        if ($there !== $here) {
            throw new InvalidArgumentException(sprintf('A tabela %s tem outras colunas nesta instalação: a exportação é de outra versão.', $table));
        }
    }

}
