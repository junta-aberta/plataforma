<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Tenancy\Exception\MissingTenantContextException;
use App\Core\Tenancy\Model\Entity\Tenant;
use LogicException;
use Throwable;

/**
 * Tenant (freguesia) of the current request or job.
 *
 * Every domain table filters by this tenant (TenantScopedQuery). With no tenant
 * set, no query on a domain table runs: the context fails closed.
 *
 * The tenant is only set by blocks with a guaranteed start and end:
 *  - run(): the ResolveTenant middleware (HTTP request), the TenantRunner
 *    (commands and jobs) and the tests. Switching tenants midway is refused.
 *  - runAs() and withoutScoping(): global administration, with a
 *    GlobalAuthorization, always recorded in the audit_log.
 * At the end of each block (finally) the previous state is restored, so that a
 * long-running process never inherits the tenant of the previous job.
 */
class TenantContext {

/**
 * Current tenant, or null.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant|null
 */
    private static ?Tenant $_tenant = null;

/**
 * True while a withoutScoping() block is running.
 *
 * @var bool
 */
    private static bool $_withoutScoping = false;

/**
 * Id of the audit_log entry of the running global block (withoutScoping/runAs).
 *
 * @var int|null
 */
    private static ?int $_auditId = null;

/**
 * Operations (type and table) executed in the running global block.
 *
 * @var array<int, string>
 */
    private static array $_operations = [];

/**
 * Current tenant.
 *
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 * @throws \App\Core\Tenancy\Exception\MissingTenantContextException No tenant set.
 */
    public static function current(): Tenant {
        if (self::$_tenant === null) {
            throw new MissingTenantContextException();
        }

        return self::$_tenant;
    }

/**
 * Id of the current tenant.
 *
 * @return int
 * @throws \App\Core\Tenancy\Exception\MissingTenantContextException No tenant set.
 */
    public static function id(): int {
        return (int)self::current()->id;
    }

/**
 * Whether a tenant is set.
 *
 * @return bool
 */
    public static function isSet(): bool {
        return self::$_tenant !== null;
    }

/**
 * Whether scoping is disabled (a withoutScoping block is running).
 *
 * @return bool
 */
    public static function isScopingDisabled(): bool {
        return self::$_withoutScoping;
    }

/**
 * Runs $block with $tenant as the current tenant and clears the context at the
 * end, even on exception.
 *
 * Cannot be called with another tenant already set: switching freguesia midway
 * through a request or a job is only possible with runAs().
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant of the request or job.
 * @param callable $block Code to run.
 * @return mixed Whatever $block returns.
 * @throws \LogicException If a tenant or a global block is already running.
 */
    public static function run(Tenant $tenant, callable $block): mixed {
        if (self::$_tenant !== null || self::$_withoutScoping) {
            throw new LogicException('A tenant is already set: switching tenants requires a GlobalAuthorization.');
        }
        if (empty($tenant->id)) {
            throw new LogicException('Tenant without an id.');
        }

        self::$_tenant = $tenant;
        try {
            return $block();
        } finally {
            self::$_tenant = null;
        }
    }

/**
 * Runs $block as if the request belonged to the freguesia $tenant (global
 * administration).
 *
 * Scoping stays active, but for $tenant. It is recorded in the audit_log.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Freguesia being acted on.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who asks, and from where.
 * @param string $reason Why it is needed (recorded in the audit_log).
 * @param callable $block Code to run.
 * @return mixed Whatever $block returns.
 * @throws \LogicException Without a reason.
 */
    public static function runAs(Tenant $tenant, GlobalAuthorization $authorization, string $reason, callable $block): mixed {
        return self::_globalBlock('tenancy.run_as', $tenant, false, $authorization, $reason, $block);
    }

/**
 * Runs $block without tenant scoping (global administration).
 *
 * It is recorded in the audit_log, with every operation (type and table)
 * executed. Even without scoping, an INSERT into a domain table still requires
 * a tenant_id.
 *
 * @param \App\Core\Auth\GlobalAuthorization $authorization Who asks, and from where.
 * @param string $reason Why it is needed (recorded in the audit_log).
 * @param callable $block Code to run.
 * @return mixed Whatever $block returns.
 * @throws \LogicException Without a reason.
 */
    public static function withoutScoping(GlobalAuthorization $authorization, string $reason, callable $block): mixed {
        return self::_globalBlock('tenancy.without_scoping', null, true, $authorization, $reason, $block);
    }

/**
 * Records an operation executed during a global block (called by the query).
 *
 * @param string $operation Operation type and table, e.g. "update news_items".
 * @return void
 */
    public static function recordOperation(string $operation): void {
        if (self::$_auditId === null) {
            return;
        }
        self::$_operations[] = $operation;
    }

/**
 * Runs a global administration block, recorded in the audit_log, and restores
 * the previous context at the end.
 *
 * @param string $action Action recorded in the audit_log.
 * @param \App\Core\Tenancy\Model\Entity\Tenant|null $tenant Tenant to use, or null.
 * @param bool $withoutScoping Whether scoping is disabled.
 * @param \App\Core\Auth\GlobalAuthorization $authorization Global administration authorization.
 * @param string $reason Reason (mandatory).
 * @param callable $block Code to run.
 * @return mixed Whatever $block returns.
 * @throws \LogicException Without a reason.
 */
    private static function _globalBlock(string $action, ?Tenant $tenant, bool $withoutScoping, GlobalAuthorization $authorization, string $reason, callable $block): mixed {
        if (trim($reason) === '') {
            throw new LogicException('Global administration requires a reason.');
        }

        $previousState = [self::$_tenant, self::$_withoutScoping, self::$_auditId, self::$_operations];

        // The entry is written before the block runs: if writing fails, the block does not run.
        $auditId = AuditLogger::record($action, $authorization, $reason, $tenant?->id === null ? null : (int)$tenant->id);

        self::$_tenant = $tenant;
        self::$_withoutScoping = $withoutScoping;
        self::$_auditId = $auditId;
        self::$_operations = [];

        $error = null;
        try {
            return $block();
        } catch (Throwable $throwable) {
            $error = $throwable;
            throw $throwable;
        } finally {
            $operations = self::$_operations;
            [self::$_tenant, self::$_withoutScoping, self::$_auditId, self::$_operations] = $previousState;
            AuditLogger::finish($auditId, $operations, $error);
        }
    }

}
