<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Tenancy\Exception\TenantViolationException;
use Nata\Database\Query\Upsert;
use Nata\ORM\Query;
use Nata\ORM\Table;

/**
 * Query on a domain table: applies the tenant condition right before the SQL is
 * generated.
 *
 * - SELECT: AND <alias>.tenant_id = ?
 * - UPDATE/DELETE: AND tenant_id = ?
 * - INSERT: tenant_id must be the context's (filled in if missing).
 * - Raw SQL and UPSERT are refused.
 *
 * Every ORM operation (find, get, count, exists, save, delete, updateAll,
 * deleteAll, associations and eager loading) goes through Table::query() and
 * ends up in sql(), so this is the only door to the database.
 *
 * The condition is idempotent: it is applied once per query, a clone (count(),
 * pagination) inherits it without duplicating it, and clearWhere(), which removes
 * every condition, forces it to be applied again. where() adds to the conditions
 * (NataPHP >= 1.2.0), so it never removes the tenant condition.
 */
class TenantScopedQuery extends Query {

/**
 * Tenant column.
 *
 * @var string
 */
    public const COLUMN = 'tenant_id';

/**
 * True when the tenant condition is already among this query's conditions.
 *
 * @var bool
 */
    private bool $_scopeApplied = false;

/**
 * Alias of the table in the FROM (the SELECT condition uses it, to avoid
 * ambiguity with joins).
 *
 * @var string
 */
    private string $_tenantAlias;

/**
 * True when the FROM is a subquery that is already scoped (the condition lives
 * there).
 *
 * @var bool
 */
    private bool $_fromScopedSubquery = false;

/**
 * True when an INSERT went through the tenant_id check in values().
 *
 * @var bool
 */
    private bool $_insertChecked = false;

/**
 * Builds the query for the domain table $table.
 *
 * @param \Nata\ORM\Table $table Domain table.
 */
    public function __construct(Table $table) {
        parent::__construct($table);
        $this->_tenantAlias = (string)$table->alias();
    }

/**
 * SQL of the query, with the tenant condition.
 *
 * beforeFind runs before the condition is applied, so a listener that calls
 * clearWhere() cannot remove it. If something removes it while the query is
 * being built (clearWhere() or a new from() during eager loading), the condition
 * is applied again and the SQL generated once more.
 *
 * @return string
 */
    public function sql() {
        $this->triggerBeforeFind();
        $this->_applyScope();
        $sql = parent::sql();
        if (!$this->_scopeApplied) {
            $this->_applyScope();
            $sql = parent::sql();
        }

        return $sql;
    }

/**
 * Executes the query. Raw SQL is refused: it would bypass the tenant condition.
 *
 * @param string|null $sql Must be null.
 * @param array $params Parameters (ignored without $sql).
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolationException With raw SQL.
 */
    public function execute($sql = null, array $params = []) {
        if ($sql !== null) {
            throw new TenantViolationException(sprintf(
                'Raw SQL is not allowed on a domain table (%s).',
                $this->repository()->table()
            ));
        }

        return parent::execute();
    }

/**
 * Removes every WHERE condition, the tenant condition included: it is applied
 * again when the SQL is generated, so the query never runs unscoped.
 *
 * where() needs no override: it only adds conditions.
 *
 * @return mixed
 */
    public function clearWhere() {
        $result = parent::clearWhere();
        $this->_scopeApplied = false;

        return $result;
    }

/**
 * Sets the FROM. Only the table itself (with any alias) or a domain subquery
 * are accepted.
 *
 * @param mixed $table Table or subquery.
 * @param string|null $alias Alias.
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolationException With another table.
 */
    public function from($table = null, $alias = null) {
        if ($table === null) {
            return parent::from();
        }

        if ($table instanceof self) {
            $this->_fromScopedSubquery = true;
        } elseif (is_string($table) && trim($table, '`') === $this->repository()->table()) {
            $this->_fromScopedSubquery = false;
            $this->_tenantAlias = (string)($alias ?: $table);
        } else {
            throw new TenantViolationException(sprintf(
                'A query on %s can only read from its own table or from a domain subquery.',
                $this->repository()->table()
            ));
        }
        $this->_scopeApplied = false;

        return parent::from($table, $alias);
    }

/**
 * Values of an INSERT: tenant_id must be the context's (filled in if missing).
 *
 * @param array|string|null $fields Fields and values.
 * @param mixed $value Value, when $fields is a name.
 * @return mixed
 */
    public function values($fields = null, $value = null) {
        if ($fields === null) {
            return parent::values();
        }

        return parent::values($this->_valuesWithTenant($fields, $value));
    }

/**
 * Values of an UPDATE. Changing the tenant_id of records is refused: it would
 * move data from one freguesia to another. Only the current tenant_id itself is
 * accepted (the ORM sends it when saving an entity), and never without scoping.
 *
 * @param array|string|null $fields Fields and values.
 * @param mixed $value Value, when $fields is a name.
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolationException With another tenant_id in the values.
 */
    public function set($fields = null, $value = null) {
        $values = is_array($fields) ? $fields : [$fields => $value];
        foreach ($values as $field => $fieldValue) {
            if (!is_string($field) || self::_columnName($field) !== self::COLUMN) {
                continue;
            }
            $sameTenant = !TenantContext::isScopingDisabled() && TenantContext::isSet() && (int)$fieldValue === TenantContext::id();
            if (!$sameTenant) {
                throw new TenantViolationException(sprintf('Changing the tenant_id is not allowed in %s.', $this->repository()->table()));
            }
        }

        return parent::set($fields, $value);
    }

/**
 * Adds values to an INSERT, with the same check as values().
 *
 * @param array|string $fields Fields and values.
 * @param mixed $value Value, when $fields is a name.
 * @return mixed
 */
    public function addValues($fields, $value = null) {
        return parent::addValues($this->_valuesWithTenant($fields, $value));
    }

/**
 * Result cache with the key prefixed by the tenant.
 *
 * Without this, Table::get($id, ['cache' => ...]) would use the same key in every
 * freguesia and return to one the cached record of another. Without scoping,
 * caching is refused.
 *
 * @param string|callable|array|false $key Key, closure or [key, config]; false turns it off.
 * @param string $config Cache configuration.
 * @return mixed
 * @throws \App\Core\Tenancy\Exception\TenantViolationException Without scoping.
 */
    public function cache($key, $config = 'default') {
        if (is_array($key)) {
            $config = $key['config'] ?? $config;
            $key = $key['key'] ?? false;
        }
        if ($key === false) {
            return parent::cache(false);
        }
        if (TenantContext::isScopingDisabled()) {
            throw new TenantViolationException('Query caching is not allowed without scoping.');
        }
        if (is_callable($key)) {
            $key = $key($this);
        }

        return parent::cache('tenant_' . TenantContext::id() . '.' . $key, $config);
    }

/**
 * UPSERT does not go through the tenant condition: refused.
 *
 * @param string $table Table.
 * @param string|null $alias Alias.
 * @return \Nata\Database\Query\Upsert Never returns.
 * @throws \App\Core\Tenancy\Exception\TenantViolationException Always.
 */
    public function upsert($table, $alias = null): Upsert {
        throw new TenantViolationException('UPSERT is not allowed on a domain table.');
    }

/**
 * Ensures the values of an INSERT carry the context's tenant_id.
 *
 * Without scoping (global administration) the tenant_id must be explicit.
 *
 * @param array|string $fields Fields and values.
 * @param mixed $value Value, when $fields is a name.
 * @return array Values with tenant_id.
 * @throws \App\Core\Tenancy\Exception\TenantViolationException With another tenant's tenant_id, or without one.
 */
    private function _valuesWithTenant($fields, $value): array {
        if (!is_array($fields)) {
            $fields = [$fields => $value];
        }

        $tableName = $this->repository()->table();
        $givenTenantId = $fields[self::COLUMN] ?? null;

        if (TenantContext::isScopingDisabled()) {
            if (empty($givenTenantId)) {
                throw new TenantViolationException(sprintf('INSERT into %s without tenant_id.', $tableName));
            }
        } else {
            $tenantId = TenantContext::id();
            if (!empty($givenTenantId) && (int)$givenTenantId !== $tenantId) {
                throw new TenantViolationException(sprintf('INSERT into %s with the tenant_id of another tenant.', $tableName));
            }
            $fields[self::COLUMN] = $tenantId;
        }

        $this->_insertChecked = true;

        return $fields;
    }

/**
 * Column name without alias or quotes (e.g. "`NewsItems`.`tenant_id`" -> "tenant_id").
 *
 * @param string $field Field.
 * @return string
 */
    private static function _columnName(string $field): string {
        $parts = explode('.', $field);

        return strtolower(trim((string)end($parts), '` '));
    }

/**
 * Applies the tenant condition, only once.
 *
 * @return void
 * @throws \App\Core\Tenancy\Exception\MissingTenantContextException Without a tenant (fails closed).
 * @throws \App\Core\Tenancy\Exception\TenantViolationException Unchecked INSERT, UPSERT.
 */
    private function _applyScope(): void {
        if ($this->_scopeApplied) {
            return;
        }

        $queryType = $this->getTypeName();
        $tableName = $this->repository()->table();

        if ($queryType === 'upsert') {
            throw new TenantViolationException('UPSERT is not allowed on a domain table.');
        }

        if ($queryType === 'insert') {
            if (!$this->_insertChecked) {
                throw new TenantViolationException(sprintf('INSERT into %s without checked values.', $tableName));
            }
            TenantContext::recordOperation('insert ' . $tableName);
            $this->_scopeApplied = true;

            return;
        }

        if (TenantContext::isScopingDisabled()) {
            TenantContext::recordOperation($queryType . ' ' . $tableName);
            $this->_scopeApplied = true;

            return;
        }

        $tenantId = TenantContext::id();
        TenantContext::recordOperation($queryType . ' ' . $tableName);

        if ($queryType === 'select' && $this->_fromScopedSubquery) {
            $this->_scopeApplied = true;

            return;
        }

        $field = $queryType === 'select' ? $this->_tenantAlias . '.' . self::COLUMN : self::COLUMN;
        parent::andWhere([$field => $tenantId]);
        $this->_scopeApplied = true;
    }

}
