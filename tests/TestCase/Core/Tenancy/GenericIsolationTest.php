<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Tenancy\Exception\TenantViolationException;
use App\Core\Tenancy\TenantScopedTable;
use Doctrine\DBAL\Types\Type;
use FilesystemIterator;
use Nata\ORM\TableRegistry;
use RecordNotFoundException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use TestCase\DatabaseTestCase;

/**
 * Isolation of ALL domain tables, discovered automatically.
 *
 * Every class that extends TenantScopedTable in src/ or Domain/ is covered without
 * writing new tests: a record is created in tenant A and it is confirmed that in
 * tenant B find, count, get, exists, updateAll, delete and deleteAll neither see it
 * nor change it.
 */
class GenericIsolationTest extends DatabaseTestCase {

/**
 * Domain tables of the application: [class => [class]].
 *
 * @return array<string, array{0: string}>
 */
    public static function domainTables(): array {
        $tables = [];
        foreach (self::_tableFiles() as $file) {
            $className = self::_classFromFile($file);
            if ($className === null || !class_exists($className)) {
                continue;
            }
            $reflection = new ReflectionClass($className);
            if ($reflection->isAbstract() || !$reflection->isSubclassOf(TenantScopedTable::class)) {
                continue;
            }
            $tables[$className] = [$className];
        }
        ksort($tables);

        return $tables;
    }

/**
 * The discovery finds the known domain tables (safeguard against an empty
 * discovery, which would make the test pass without testing anything).
 *
 * @return void
 */
    public function testDiscoversTheDomainTables(): void {
        $classNames = array_keys(self::domainTables());

        foreach (['Domain\\News\\Model\\Table\\NewsItems', 'App\\Core\\Features\\Model\\Table\\TenantFeatures', 'App\\Core\\Files\\Model\\Table\\Files'] as $expected) {
            $this->assertContains($expected, $classNames);
        }
    }

/**
 * A record of tenant A is invisible and untouchable from tenant B.
 *
 * @dataProvider domainTables
 * @param string $className Table class.
 * @return void
 */
    public function testRecordOfTenantAIsNotSeenNorChangedInTenantB(string $className): void {
        $tenantA = $this->createTenant('generico-a');
        $tenantB = $this->createTenant('generico-b');
        $table = TableRegistry::get($className);
        $tableName = $table->table();
        $alias = $table->alias();
        $primaryKey = (string)((array)$table->primaryKey())[0];

        // FKs to other domain tables do not matter here: only the isolation.
        self::_connection()->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $record = $this->withTenant($tenantA, fn () => $table->save(self::_sampleValues($table)));
        } finally {
            self::_connection()->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }
        $this->assertNotEmpty($record, $className . ': could not create the sample record.');
        $id = $record->get($primaryKey);
        $originalRow = self::_connection()->fetchAssociative(sprintf('SELECT * FROM `%s` WHERE `%s` = ?', $tableName, $primaryKey), [$id]);
        $this->assertSame((int)$tenantA->id, (int)$originalRow['tenant_id']);

        $this->withTenant($tenantB, function () use ($table, $alias, $primaryKey, $id, $className) {
            $this->assertNull($table->find()->where([$alias . '.' . $primaryKey => $id])->first(), $className . ': find');
            $this->assertSame(0, $table->find()->count(), $className . ': count');
            $this->assertFalse($table->exists([$alias . '.' . $primaryKey => $id]), $className . ': exists');
            try {
                $table->get($id);
                $this->fail($className . ': get should fail.');
            } catch (RecordNotFoundException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
            $this->assertSame(0, $table->updateAll(['updated' => '2000-01-01 00:00:00'], [$primaryKey => $id], ['timestamps' => false]), $className . ': updateAll');
            $this->assertFalse($table->delete([$primaryKey => $id]), $className . ': delete');
            $this->assertSame(0, $table->deleteAll([$primaryKey => $id]), $className . ': deleteAll');
            try {
                $table->updateAll(['tenant_id' => 0], [$primaryKey => $id]);
                $this->fail($className . ': changing tenant_id should fail.');
            } catch (TenantViolationException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        });

        $rowAfter = self::_connection()->fetchAssociative(sprintf('SELECT * FROM `%s` WHERE `%s` = ?', $tableName, $primaryKey), [$id]);
        $this->assertSame($originalRow, $rowAfter, $className . ': the record of tenant A was changed.');
    }

/**
 * Values for the required columns of a table (without id, tenant_id and automatic
 * dates).
 *
 * @param \Nata\ORM\Table $table Table.
 * @return array<string, mixed>
 */
    private static function _sampleValues($table): array {
        $schema = $table->schema();
        $values = [];
        foreach ($schema->columns() as $columnName) {
            $column = $schema->column($columnName);
            if (in_array($columnName, ['id', 'tenant_id', 'created', 'updated'], true) || $column->getAutoincrement()) {
                continue;
            }
            if (!$column->getNotnull() || $column->getDefault() !== null) {
                continue;
            }
            $type = Type::getTypeRegistry()->lookupName($column->getType());
            $values[$columnName] = match (true) {
                in_array($type, ['integer', 'smallint', 'bigint', 'boolean'], true) => 1,
                in_array($type, ['decimal', 'float'], true) => '1',
                in_array($type, ['datetime', 'datetime_immutable', 'datetimetz'], true) => '2026-01-01 10:00:00',
                in_array($type, ['date', 'date_immutable'], true) => '2026-01-01',
                $type === 'time' => '10:00:00',
                $type === 'json' => '{}',
                default => substr('isolation-' . bin2hex(random_bytes(6)), 0, max(1, (int)($column->getLength() ?: 255))),
            };
        }

        return $values;
    }

/**
 * PHP files in the Model/Table directories of src/ (src/Core/Tenancy, src/Core/Files, ...)
 * and Domain/.
 *
 * @return array<int, string>
 */
    private static function _tableFiles(): array {
        $files = [];
        foreach ([ROOT . 'src', ROOT . 'Domain'] as $rootDirectory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($rootDirectory, FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                $path = str_replace('\\', '/', $file->getPathname());
                if ($file->getExtension() === 'php' && str_contains($path, '/Model/Table/')) {
                    $files[] = $file->getPathname();
                }
            }
        }
        sort($files);

        return $files;
    }

/**
 * Fully qualified name of the class declared in a file.
 *
 * @param string $file Path.
 * @return string|null
 */
    private static function _classFromFile(string $file): ?string {
        $code = (string)file_get_contents($file);
        if (!preg_match('/^namespace\s+([^;]+);/m', $code, $namespace) || !preg_match('/^(?:abstract\s+|final\s+)?class\s+(\w+)/m', $code, $class)) {
            return null;
        }

        return trim($namespace[1]) . '\\' . $class[1];
    }

}
