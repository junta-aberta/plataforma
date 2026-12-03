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
use App\Core\Tenancy\Model\Entity\Tenant;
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
 * its audit_log entries stay; every other row with its tenant_id is deleted,
 * with its private and public files. Recorded in the audit_log.
 */
class DemoReset {

/**
 * Tables never wiped: the tenant itself and the audit trail.
 *
 * @var array<int, string>
 */
    public const KEPT_TABLES = ['tenants', 'audit_log'];

/**
 * Deletes every row and file of a demonstration freguesia.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Demonstration freguesia.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who asks.
 * @return array<string, int> Rows deleted per table.
 * @throws \LogicException The freguesia is not a demonstration.
 * @throws \Throwable A failed deletion (the rows are restored by the transaction).
 */
    public static function wipe(Tenant $tenant, GlobalAuthorization $authorization): array {
        if (!$tenant->demo) {
            throw new LogicException(sprintf('Tenant %s is not a demonstration: refusing to wipe it.', $tenant->slug));
        }
        $tenantId = (int)$tenant->id;
        $auditId = AuditLogger::record('tenancy.demo_wiped', $authorization, 'Demonstration content wiped: ' . $tenant->slug, $tenantId);

        $connection = ConnectionManager::get((string)Configure::read('Database.config'))->getDoctrineConnection();
        $tables = $connection->fetchFirstColumn(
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

        // Same layout as FileStorage: private {privateDir}/{id}/, public {publicDir}/tenants/{id}/.
        self::_deleteDirectory(FileStorage::privateDir() . $tenantId);
        self::_deleteDirectory(FileStorage::publicDir() . 'tenants' . DS . $tenantId);
        AuditLogger::finish($auditId, $operations);

        return $deleted;
    }

/**
 * Deletes a directory of the tenant's files and everything in it (never
 * following links).
 *
 * @param string $directory Directory.
 * @return void
 */
    private static function _deleteDirectory(string $directory): void {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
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
