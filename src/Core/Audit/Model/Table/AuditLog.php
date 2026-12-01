<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Audit\Model\Table;

use Nata\ORM\Table;

/**
 * Audit log of the platform (global table: tenant_id may be NULL).
 *
 * Stores, among others, every time tenant scoping is disabled and every global
 * administration action on a freguesia.
 */
class AuditLog extends Table {}
