<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Tenancy\Exception\InvalidTenantSchemaException;
use App\Core\Tenancy\Exception\TenantViolationException;
use Nata\Database\Query as DatabaseQuery;
use Nata\Event\Event;
use Nata\ORM\Entity;
use Nata\ORM\Table;

/**
 * Mandatory base of every domain table (tables with tenant_id).
 *
 * - query() returns a TenantScopedQuery: every read and write is limited to the
 *   tenant of the TenantContext.
 * - Before saving: fills in tenant_id, refuses another tenant's tenant_id,
 *   refuses changing the tenant_id of a record and refuses saving with the PK of
 *   another tenant's record (the ORM would treat that record as existing).
 * - truncate() is refused.
 * - On the first query it validates the schema: tenant_id NOT NULL and indexed,
 *   and every UNIQUE index starting with tenant_id.
 * - A new record is always inserted ($_matchUnique = false).
 */
abstract class TenantScopedTable extends Table {

/**
 * A new record is always inserted: save() never takes a row with the same
 * UNIQUE value as the existing one (NataPHP 1.1.10; ignored by 1.1.9, where the
 * code checks the duplicates itself before saving).
 *
 * @var bool
 */
    protected $_matchUnique = false;

/**
 * Tables whose schema has already been validated (by table name).
 *
 * @var array<string, bool>
 */
    private static array $_validatedSchemas = [];

/**
 * Registers the tenant guard on beforeSave, with top priority.
 *
 * It is a listener of its own (not the table's beforeSave method) so that a
 * subclass overriding beforeSave() cannot skip it.
 *
 * @param array $config Table configuration.
 */
    public function __construct(array $config = []) {
        parent::__construct($config);
        $this->eventManager()->on('Model.beforeSave', [$this, 'enforceTenantBeforeSave'], ['priority' => 1]);
    }

/**
 * Query with tenant scoping.
 *
 * @return \App\Core\Tenancy\TenantScopedQuery
 */
    public function query() {
        $this->validateTenantSchema();

        return new TenantScopedQuery($this);
    }

/**
 * Refused: it would delete the data of every tenant.
 *
 * @return never
 * @throws \App\Core\Tenancy\Exception\TenantViolationException Always.
 */
    public function truncate() {
        throw new TenantViolationException(sprintf('truncate() is not allowed on a domain table (%s).', $this->table()));
    }

/**
 * Tenant guard before an entity is saved.
 *
 * @param \Nata\Event\Event $event Model.beforeSave event.
 * @param \Nata\ORM\Entity $entity Entity being saved.
 * @return void
 * @throws \App\Core\Tenancy\Exception\TenantViolationException If the operation would touch another tenant.
 */
    final public function enforceTenantBeforeSave(Event $event, Entity $entity): void {
        $column = TenantScopedQuery::COLUMN;
        $givenTenantId = $entity->get($column);

        if (TenantContext::isScopingDisabled()) {
            if (empty($givenTenantId)) {
                throw new TenantViolationException(sprintf('Without scoping, saving to %s requires an explicit tenant_id.', $this->table()));
            }

            return;
        }

        $tenantId = TenantContext::id();

        if (!empty($givenTenantId) && (int)$givenTenantId !== $tenantId) {
            throw new TenantViolationException(sprintf('Record of %s with the tenant_id of another tenant.', $this->table()));
        }

        $primaryKey = $this->_primaryKeyValues($entity);
        if ($primaryKey !== null && !$this->_belongsToTenant($primaryKey)) {
            if ($this->_existsInOtherTenant($primaryKey)) {
                throw new TenantViolationException(sprintf('The record of %s belongs to another tenant.', $this->table()));
            }
        }

        if (empty($givenTenantId)) {
            $entity->set($column, $tenantId);
        }
    }

/**
 * Validates (once per table) the tenancy rules of the schema.
 *
 * @return void
 * @throws \App\Core\Tenancy\Exception\InvalidTenantSchemaException If the schema breaks them.
 */
    public function validateTenantSchema(): void {
        $tableName = $this->table();
        if (isset(self::$_validatedSchemas[$tableName])) {
            return;
        }

        $errors = self::tenantSchemaErrors($this->schema());
        if ($errors !== []) {
            throw new InvalidTenantSchemaException(sprintf('Domain table %s: %s', $tableName, implode(' ', $errors)));
        }

        self::$_validatedSchemas[$tableName] = true;
    }

/**
 * Tenancy rule errors in a schema (empty if it is correct).
 *
 * @param \Nata\Database\Schema $schema Table schema.
 * @return array<int, string> Error messages.
 */
    public static function tenantSchemaErrors($schema): array {
        $column = TenantScopedQuery::COLUMN;
        $errors = [];

        $columnDefinition = $schema->column($column);
        if ($columnDefinition === null) {
            return ['the tenant_id column is missing.'];
        }
        if (!$columnDefinition->getNotnull()) {
            $errors[] = 'tenant_id must be NOT NULL.';
        }

        $isIndexed = false;
        foreach ((array)$schema->indexes() as $index) {
            $indexColumns = $index->getColumns();
            if (($indexColumns[0] ?? null) === $column) {
                $isIndexed = true;
            }
        }
        if (!$isIndexed) {
            $errors[] = 'tenant_id must have an index (starting with tenant_id).';
        }

        foreach ($schema->uniqueIndexes() as $index) {
            if ($index->isPrimary()) {
                continue;
            }
            $indexColumns = $index->getColumns();
            if (($indexColumns[0] ?? null) !== $column) {
                $errors[] = sprintf('the UNIQUE index %s must start with tenant_id.', $index->getName());
            }
        }

        return $errors;
    }

/**
 * Values of the entity's primary key, or null if any is missing.
 *
 * @param \Nata\ORM\Entity $entity Entity.
 * @return array<string, mixed>|null
 */
    private function _primaryKeyValues(Entity $entity): ?array {
        $values = [];
        foreach ((array)$this->primaryKey() as $field) {
            $value = $entity->get($field);
            if (empty($value)) {
                return null;
            }
            $values[$field] = $value;
        }

        return $values;
    }

/**
 * Whether a record with this key exists in the current tenant.
 *
 * @param array<string, mixed> $primaryKey Primary key values.
 * @return bool
 */
    private function _belongsToTenant(array $primaryKey): bool {
        $conditions = [];
        foreach ($primaryKey as $field => $value) {
            $conditions[$this->aliasField($field)] = $value;
        }

        return (bool)$this->query()->select(array_keys($conditions))->where($conditions)->hydrate(false)->first();
    }

/**
 * Whether a record with this key exists in any tenant (unscoped lookup, only to
 * refuse the operation: nothing is returned to the caller).
 *
 * @param array<string, mixed> $primaryKey Primary key values.
 * @return bool
 */
    private function _existsInOtherTenant(array $primaryKey): bool {
        $query = (new DatabaseQuery($this->connection()))
            ->select(array_keys($primaryKey))
            ->from($this->table(), $this->table())
            ->where($primaryKey)
            ->limit(1);

        return (bool)$query->fetch();
    }

}
