<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Portability;

use App\Command\SchemaMigrate;
use App\Core\Files\FileStorage;
use App\Core\Files\ResponsiveImages;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\DemoReset;
use App\Core\Theme\AppIcons;
use Doctrine\DBAL\Connection;
use FilesystemIterator;
use Nata\Core\Configure;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * All the data of a freguesia in one ZIP, in open formats, that TenantImport
 * puts back in another installation of the same version:
 *
 *   LEIA-ME.md            what is in the file and how it is organised (pt-PT)
 *   manifesto.json        format, versions (migrations), tables with their
 *                         columns and rows, files with size and SHA-256
 *   freguesia.json        the row of the freguesia (tenants)
 *   dados/<tabela>.jsonl  one JSON object per line, one file per table with a
 *                         tenant_id (found in the schema: a new module is in
 *                         the next export with no change here)
 *   ficheiros/publico/<chave>, ficheiros/privado/<chave>
 *                         every file, with the key of its store (the paths in
 *                         the tables stay valid)
 *
 * Left out, with the reason in the manifest and in LEIA-ME.md: what belongs to
 * the installation or only works in it (EXCLUDED_TABLES), the password
 * hashes (EXCLUDED_COLUMNS) and the sensitive tables of a module when who asked
 * for the export lacks its permission (ExportRestrictions). Rows are read in batches by id and files one at a
 * time, so a large freguesia never fills the memory; it runs in the
 * scheduled_run (DataExports), never in a web request.
 *
 * Reads with the connection and an explicit tenant_id (like DemoReset): the
 * tables are found in the schema, not through the ORM.
 */
final class TenantExport {

/**
 * Format of the file (manifesto.json "formato").
 *
 * @var string
 */
    public const FORMAT = 'junta-aberta-exportacao';

/**
 * Version of the format; TenantImport refuses another one.
 *
 * @var int
 */
    public const FORMAT_VERSION = 1;

/**
 * Tables with a tenant_id that are not the freguesia's data, with the reason.
 *
 * @var array<string, string>
 */
    public const EXCLUDED_TABLES = [
        'data_exports' => 'O registo das próprias exportações.',
        'account_tokens' => 'Links de uso único (definir a palavra-passe, confirmar um email): valem só na instalação que os enviou.',
        'facebook_pages' => 'O acesso à página do Facebook está cifrado com a chave desta instalação: noutra instalação, liga-se a página de novo.',
        'campaign_visits' => 'Estatísticas das campanhas de divulgação da plataforma, não da junta.',
    ];

/**
 * Columns left out of a table, with the reason.
 *
 * @var array<string, array<string, string>>
 */
    public const EXCLUDED_COLUMNS = [
        'users' => ['password_hash' => 'As palavras-passe não saem da instalação: noutra instalação, cada conta define uma nova (em «Criar conta ou recuperar o acesso», na página de entrada).'],
    ];

/**
 * Rows read per query.
 *
 * @var int
 */
    private const BATCH = 1000;

/**
 * Extensions of files that are already compressed (stored as they are).
 *
 * @var array<int, string>
 */
    private const STORED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'pdf', 'zip', 'gz', 'pmtiles', 'mp4', 'mp3', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'woff2'];

/**
 * Integer column types (exported as numbers).
 *
 * @var array<int, string>
 */
    private const INTEGER_TYPES = ['tinyint', 'smallint', 'mediumint', 'int', 'bigint'];

/**
 * Builds the export of a freguesia.
 *
 * @param int $tenantId Freguesia.
 * @param string $zipPath Where to write the ZIP (replaced if it exists).
 * @param int $now Time of the export.
 * @param array<string, string> $restricted Sensitive tables left out (table => reason,
 *   ExportRestrictions::excludedFor() of who asked for it).
 * @return array{rows: int, files: int, tables: int} What went in.
 * @throws \RuntimeException The ZIP cannot be written, or a file cannot be read.
 */
    public static function build(int $tenantId, string $zipPath, int $now, array $restricted = []): array {
        $connection = DemoReset::connection();
        $workDir = self::_workDir();
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create the export file.');
        }
        try {
            $tenant = $connection->fetchAssociative('SELECT * FROM `tenants` WHERE id = ?', [$tenantId]);
            if ($tenant === false) {
                throw new RuntimeException('Unknown tenant.');
            }
            $tenantColumns = self::columns($connection, 'tenants');
            $tenantRow = self::_typed($tenant, $tenantColumns);
            $tenantJson = self::_json($tenantRow, JSON_PRETTY_PRINT) . "\n";
            $zip->addFromString('freguesia.json', $tenantJson);

            $tables = [];
            $totalRows = 0;
            foreach (self::tables($connection) as $table) {
                if (isset($restricted[$table])) {
                    continue;
                }
                $columns = self::columns($connection, $table);
                foreach (array_keys(self::EXCLUDED_COLUMNS[$table] ?? []) as $excluded) {
                    unset($columns[$excluded]);
                }
                $dataFile = $workDir . DS . $table . '.jsonl';
                $rows = self::_writeRows($connection, $table, array_keys($columns), $columns, $tenantId, $dataFile);
                $entry = 'dados/' . $table . '.jsonl';
                $zip->addFile($dataFile, $entry);
                $zip->setCompressionName($entry, ZipArchive::CM_DEFLATE);
                $tables[$table] = [
                    'ficheiro' => $entry,
                    'linhas' => $rows,
                    'sha256' => hash_file('sha256', $dataFile),
                    'colunas' => array_map(fn (array $column) => ['nome' => $column['name'], 'tipo' => $column['type'], 'nulo' => $column['nullable']], array_values($columns)),
                ];
                $totalRows += $rows;
            }

            $files = [];
            foreach (self::files($connection, $tenantId) as $file) {
                $entry = 'ficheiros/' . ($file['store'] === FileStorage::PUBLIC ? 'publico' : 'privado') . '/' . $file['key'];
                $local = $file['local'] ?? self::_copyFromStore($file['store'], $file['key'], $workDir);
                $zip->addFile($local, $entry);
                $extension = strtolower((string)pathinfo($file['key'], PATHINFO_EXTENSION));
                $zip->setCompressionName($entry, in_array($extension, self::STORED_EXTENSIONS, true) ? ZipArchive::CM_STORE : ZipArchive::CM_DEFLATE);
                $files[] = ['ficheiro' => $entry, 'tamanho' => (int)filesize($local), 'sha256' => hash_file('sha256', $local)];
            }

            $manifest = [
                'formato' => self::FORMAT,
                'versao_formato' => self::FORMAT_VERSION,
                'exportado_em' => gmdate('Y-m-d\TH:i:s\Z', $now),
                'freguesia' => ['id' => $tenantId, 'slug' => (string)$tenant['slug'], 'nome' => (string)$tenant['name'], 'dominio' => (string)$tenant['domain']],
                'migracoes' => self::migrations(),
                'freguesia_colunas' => array_map(fn (array $column) => ['nome' => $column['name'], 'tipo' => $column['type'], 'nulo' => $column['nullable']], array_values($tenantColumns)),
                'tabelas' => $tables,
                'tabelas_excluidas' => self::EXCLUDED_TABLES + array_intersect_key($restricted, array_flip(self::tables($connection))),
                'colunas_excluidas' => self::EXCLUDED_COLUMNS,
                'ficheiros' => $files,
            ];
            $zip->addFromString('manifesto.json', self::_json($manifest, JSON_PRETTY_PRINT) . "\n");
            $zip->addFromString('LEIA-ME.md', ExportReadme::render($manifest));

            if (!$zip->close()) {
                throw new RuntimeException('Cannot write the export file: ' . $zip->getStatusString());
            }
        } catch (Throwable $throwable) {
            @$zip->close();
            if (is_file($zipPath)) {
                unlink($zipPath);
            }

            throw $throwable;
        } finally {
            self::_removeDirectory($workDir);
        }

        return ['rows' => $totalRows, 'files' => count($files), 'tables' => count($tables)];
    }

/**
 * The tables of the freguesia's data: every table with a tenant_id, except
 * EXCLUDED_TABLES, by name.
 *
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @return array<int, string>
 */
    public static function tables(Connection $connection): array {
        $tables = $connection->fetchFirstColumn(
            'SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = ? ORDER BY TABLE_NAME',
            ['tenant_id']
        );

        return array_values(array_filter(array_map('strval', $tables), fn (string $table) => !isset(self::EXCLUDED_TABLES[$table])));
    }

/**
 * The columns of a table, in order: name, type, nullable.
 *
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param string $table Table.
 * @return array<string, array{name: string, type: string, nullable: bool}>
 */
    public static function columns(Connection $connection, string $table): array {
        $columns = [];
        $rows = $connection->fetchAllAssociative(
            'SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$table]
        );
        foreach ($rows as $row) {
            $columns[(string)$row['COLUMN_NAME']] = ['name' => (string)$row['COLUMN_NAME'], 'type' => strtolower((string)$row['DATA_TYPE']), 'nullable' => $row['IS_NULLABLE'] === 'YES'];
        }

        return $columns;
    }

/**
 * The migrations of this version of the platform (the "version" of the
 * schema), without the ones of the product site, which another installation
 * may not have. The code, not schema_updates: an older installation may still
 * list migrations renamed since; whether they are applied shows in the
 * columns, compared table by table.
 *
 * @return array<int, string>
 */
    public static function migrations(): array {
        $names = array_keys(SchemaMigrate::files());

        return array_values(array_filter($names, fn (string $name) => !str_starts_with($name, 'site/')));
    }

/**
 * Every file of the freguesia, as {store, key, local (a path on the disk, or
 * null to read it from the store)}. On the local disk, everything under its
 * folders (except the uploads never saved); in an object storage, the files
 * of the files table and their copies (widths, app icons), plus what always
 * stays on the disk (the images of the texts, the map tiles).
 *
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param int $tenantId Freguesia.
 * @return array<int, array{store: string, key: string, local: ?string}>
 */
    public static function files(Connection $connection, int $tenantId): array {
        $files = [];
        $publicRoot = FileStorage::publicDir();
        $privateRoot = FileStorage::privateDir();
        $publicFolder = $publicRoot . 'tenants' . DS . $tenantId;
        $privateFolder = $privateRoot . $tenantId;
        $temporaryUploads = $privateFolder . DS . 'uploads' . DS . 'tmp' . DS;

        if (FileStorage::isLocal(FileStorage::PUBLIC)) {
            $files = array_merge($files, self::_walk($publicFolder, $publicRoot, FileStorage::PUBLIC));
        } else {
            foreach (['uploads', StreetMap::TILES_FOLDER] as $diskOnly) {
                $files = array_merge($files, self::_walk($publicFolder . DS . $diskOnly, $publicRoot, FileStorage::PUBLIC));
            }
        }
        if (FileStorage::isLocal(FileStorage::PRIVATE)) {
            $files = array_merge($files, array_filter(
                self::_walk($privateFolder, $privateRoot, FileStorage::PRIVATE),
                fn (array $file) => !str_starts_with((string)$file['local'], $temporaryUploads)
            ));
        }

        $known = [];
        foreach ($files as $file) {
            $known[$file['store'] . '|' . $file['key']] = true;
        }
        $lastId = 0;
        do {
            $rows = $connection->fetchAllAssociative(
                'SELECT id, store, path, mime FROM `files` WHERE tenant_id = ? AND id > ? ORDER BY id LIMIT ' . self::BATCH,
                [$tenantId, $lastId]
            );
            foreach ($rows as $row) {
                $lastId = (int)$row['id'];
                $store = (string)$row['store'];
                if (FileStorage::isLocal($store)) {
                    continue;
                }
                $candidates = [(string)$row['path']];
                if ($store === FileStorage::PUBLIC && str_starts_with((string)$row['mime'], 'image/')) {
                    foreach (ResponsiveImages::WIDTHS as $width) {
                        $candidates[] = ResponsiveImages::variantPath((string)$row['path'], $width);
                    }
                    foreach (AppIcons::SIZES as $size) {
                        $candidates[] = AppIcons::iconPath((string)$row['path'], 'app', $size);
                    }
                    $candidates[] = AppIcons::iconPath((string)$row['path'], 'maskable', AppIcons::MASKABLE_SIZE);
                }
                foreach ($candidates as $index => $key) {
                    if (isset($known[$store . '|' . $key]) || ($index > 0 && !FileStorage::exists($key, $store))) {
                        continue;
                    }
                    $known[$store . '|' . $key] = true;
                    $files[] = ['store' => $store, 'key' => $key, 'local' => null];
                }
            }
        } while (count($rows) === self::BATCH);

        usort($files, fn (array $a, array $b) => strcmp($a['store'] . '/' . $a['key'], $b['store'] . '/' . $b['key']));

        return $files;
    }

/**
 * Converts a row read from the database to the types of the export: integers
 * as numbers, JSON columns as JSON, the rest as text (or null).
 *
 * @param array<string, mixed> $row Row.
 * @param array<string, array{name: string, type: string, nullable: bool}> $columns Columns.
 * @return array<string, mixed>
 */
    public static function typedRow(array $row, array $columns): array {
        return self::_typed($row, $columns);
    }

/**
 * Writes the rows of a table, one JSON object per line, in batches by id.
 *
 * @param \Doctrine\DBAL\Connection $connection Connection.
 * @param string $table Table.
 * @param array<int, string> $names Columns to write.
 * @param array<string, array{name: string, type: string, nullable: bool}> $columns Columns.
 * @param int $tenantId Freguesia.
 * @param string $target File.
 * @return int Rows written.
 * @throws \RuntimeException The file cannot be written.
 */
    private static function _writeRows(Connection $connection, string $table, array $names, array $columns, int $tenantId, string $target): int {
        $handle = fopen($target, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Cannot write ' . $target);
        }
        $select = implode(', ', array_map(fn (string $name) => '`' . $name . '`', $names));
        $count = 0;
        $lastId = 0;
        try {
            do {
                $rows = $connection->fetchAllAssociative(
                    'SELECT ' . $select . ' FROM `' . $table . '` WHERE tenant_id = ? AND id > ? ORDER BY id LIMIT ' . self::BATCH,
                    [$tenantId, $lastId]
                );
                foreach ($rows as $row) {
                    $lastId = (int)$row['id'];
                    fwrite($handle, self::_json(self::_typed($row, $columns)) . "\n");
                    $count++;
                }
            } while (count($rows) === self::BATCH);
        } finally {
            fclose($handle);
        }

        return $count;
    }

/**
 * Converts the values of a row (see typedRow()).
 *
 * @param array<string, mixed> $row Row.
 * @param array<string, array{name: string, type: string, nullable: bool}> $columns Columns.
 * @return array<string, mixed>
 */
    private static function _typed(array $row, array $columns): array {
        $typed = [];
        foreach ($row as $name => $value) {
            $type = $columns[$name]['type'] ?? 'text';
            if ($value === null) {
                $typed[$name] = null;
            } elseif (in_array($type, self::INTEGER_TYPES, true)) {
                $typed[$name] = (int)$value;
            } elseif ($type === 'json') {
                $typed[$name] = json_decode((string)$value, true);
            } else {
                $typed[$name] = (string)$value;
            }
        }

        return $typed;
    }

/**
 * JSON with the text as it is (accents, slashes).
 *
 * @param mixed $value Value.
 * @param int $flags More flags.
 * @return string
 */
    private static function _json(mixed $value, int $flags = 0): string {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR | $flags);
    }

/**
 * The files under a folder (never following links), with their key relative
 * to the root of the store.
 *
 * @param string $folder Folder.
 * @param string $root Root of the store (with the separator).
 * @param string $store Store.
 * @return array<int, array{store: string, key: string, local: string}>
 */
    private static function _walk(string $folder, string $root, string $store): array {
        if (!is_dir($folder) || is_link($folder)) {
            return [];
        }
        $files = [];
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
        foreach ($entries as $entry) {
            if ($entry->isDir() || $entry->isLink()) {
                continue;
            }
            $key = str_replace(DS, '/', substr($entry->getPathname(), strlen($root)));
            $files[] = ['store' => $store, 'key' => $key, 'local' => $entry->getPathname()];
        }

        return $files;
    }

/**
 * Copies a file of an object storage to the work folder.
 *
 * @param string $store Store.
 * @param string $key Key.
 * @param string $workDir Work folder.
 * @return string Local path.
 * @throws \RuntimeException The file cannot be read.
 */
    private static function _copyFromStore(string $store, string $key, string $workDir): string {
        $contents = FileStorage::readKey($key, $store);
        if ($contents === null) {
            throw new RuntimeException('Cannot read the file ' . $store . '/' . $key);
        }
        $local = $workDir . DS . 'files' . DS . sha1($store . '/' . $key);
        if (!is_dir(dirname($local))) {
            mkdir(dirname($local), 0770, true);
        }
        file_put_contents($local, $contents);

        return $local;
    }

/**
 * A new work folder for the export.
 *
 * @return string
 */
    private static function _workDir(): string {
        $directory = rtrim((string)(Configure::read('Exports.workDir') ?: sys_get_temp_dir()), '/\\') . DS . 'junta-aberta-export-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700, true);

        return $directory;
    }

/**
 * Removes a work folder and what is in it.
 *
 * @param string $directory Folder.
 * @return void
 */
    private static function _removeDirectory(string $directory): void {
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
