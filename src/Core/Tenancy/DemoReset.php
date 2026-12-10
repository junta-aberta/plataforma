<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Files\FileStorage;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\Model\Entity\Tenant;
use Doctrine\DBAL\Connection;
use FilesystemIterator;
use LogicException;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Wipes the content of a demonstration freguesia (tenants.demo), so that the
 * seed can create it again (`seed --replace`, e.g. every night, keeping the
 * dates of the demonstration current).
 *
 * Only a freguesia marked as a demonstration can be wiped: a real freguesia is
 * refused before anything is touched. The tenant row itself (and its id) and
 * its audit_log entries stay; every other row with its tenant_id is deleted.
 * Recorded in the audit_log.
 *
 * The files are not deleted with the rows: the seed wipes and recreates inside
 * one transaction, lists the files before (files()) and deletes the old ones
 * only after the commit (deleteFiles()), so a failure halfway leaves the
 * demonstration as it was, never empty.
 */
class DemoReset {

/**
 * Tables never wiped: the tenant itself, the audit trail, the visits that
 * came from a campaign (a flyer pointing at the demonstration) and the map of
 * the freguesia (imported once from OpenStreetMap, not content of the seed).
 *
 * @var array<int, string>
 */
    public const KEPT_TABLES = ['tenants', 'audit_log', 'campaign_visits', 'tenant_maps', 'street_lines'];

/**
 * Deletes every row of a demonstration freguesia (not its files: see
 * files() and deleteFiles()). Call it inside a transaction, so that the rows
 * come back if what follows fails.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Demonstration freguesia.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who asks.
 * @return array<string, int> Rows deleted per table.
 * @throws \LogicException The freguesia is not a demonstration.
 * @throws \Throwable A failed deletion (the caller's transaction restores the rows).
 */
    public static function wipe(Tenant $tenant, GlobalAuthorization $authorization): array {
        if (!$tenant->demo) {
            throw new LogicException(sprintf('Tenant %s is not a demonstration: refusing to wipe it.', $tenant->slug));
        }
        $tenantId = (int)$tenant->id;
        $auditId = AuditLogger::record('tenancy.demo_wiped', $authorization, 'Demonstration content wiped: ' . $tenant->slug, $tenantId);

        $connection = self::connection();
        $tables =$connection->fetchFirstColumn(
            'SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = ? ORDER BY TABLE_NAME',
            ['tenant_id']
        );
        $deleted = [];
        $operations = [];
        // Every row of the tenant goes, so the foreign keys are consistent again at the end.
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $table) {
                if (in_array($table, self::KEPT_TABLES, true)) {
                    continue;
                }
                $count = (int)$connection->executeStatement('DELETE FROM `' . str_replace('`', '', (string)$table) . '` WHERE tenant_id = ?', [$tenantId]);
                $deleted[(string)$table] = $count;
                if ($count > 0) {
                    $operations[] = 'delete ' . $table;
                }
            }
        } catch (Throwable $throwable) {
            AuditLogger::finish($auditId, $operations, $throwable);

            throw $throwable;
        } finally {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }

        AuditLogger::finish($auditId, $operations);

        return $deleted;
    }

/**
 * The connection of the application's tables (the one of the transaction that
 * wraps a wipe and what recreates the content).
 *
 * @return \Doctrine\DBAL\Connection
 */
    public static function connection(): Connection {
        return ConnectionManager::get((string)Configure::read('Database.config'))->getDoctrineConnection();
    }

/**
 * The folders of a tenant's files, in the layout of FileStorage: private
 * {privateDir}/{id}/, public {publicDir}/tenants/{id}/.
 *
 * @param int $tenantId Tenant.
 * @return array<int, string>
 */
    public static function directories(int $tenantId): array {
        return [
            FileStorage::privateDir() . $tenantId,
            FileStorage::publicDir() . 'tenants' . DS . $tenantId,
        ];
    }

/**
 * Every file of a tenant on disk (never following links), except the map
 * tiles (public/tenants/{id}/map/), which stay with the map's tables.
 *
 * @param int $tenantId Tenant.
 * @return array<int, string> Absolute paths.
 */
    public static function files(int $tenantId): array {
        $files = [];
        $mapFolder = FileStorage::publicDir() . 'tenants' . DS . $tenantId . DS . StreetMap::TILES_FOLDER . DS;
        foreach (self::directories($tenantId) as $directory) {
            if (!is_dir($directory) || is_link($directory)) {
                continue;
            }
            $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
            foreach ($entries as $entry) {
                if (!$entry->isDir() && !str_starts_with($entry->getPathname(), $mapFolder)) {
                    $files[] = $entry->getPathname();
                }
            }
        }
        sort($files);

        return $files;
    }

/**
 * Deletes some files of a tenant, and then the folders left empty. Never
 * throws: a file that cannot be deleted is returned, for a warning.
 *
 * @param int $tenantId Tenant.
 * @param array<int, string> $files Absolute paths, from files().
 * @return array<int, string> The files that could not be deleted.
 */
    public static function deleteFiles(int $tenantId, array $files): array {
        $failed = [];
        foreach ($files as $file) {
            if ((is_file($file) || is_link($file)) && (!is_writable(dirname($file)) || !unlink($file))) {
                $failed[] = $file;
            }
        }
        foreach (self::directories($tenantId) as $directory) {
            self::_removeEmptyDirectories($directory);
        }

        return $failed;
    }

/**
 * Removes the empty folders under a folder, and the folder itself if it ends
 * up empty (never following links).
 *
 * @param string $directory Folder.
 * @return void
 */
    private static function _removeEmptyDirectories(string $directory): void {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($entries as $entry) {
            if ($entry->isDir() && !$entry->isLink() && self::_isEmpty($entry->getPathname())) {
                rmdir($entry->getPathname());
            }
        }
        if (self::_isEmpty($directory)) {
            rmdir($directory);
        }
    }

/**
 * Whether a folder has nothing in it (the error handler of NataPHP reports a
 * warning even with @, so a folder with files is never handed to rmdir()).
 *
 * @param string $directory Folder.
 * @return bool
 */
    private static function _isEmpty(string $directory): bool {
        return !(new FilesystemIterator($directory))->valid();
    }

}
