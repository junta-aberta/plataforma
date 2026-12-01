<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Roles of each user (fregues, staff, executivo, junta_admin). Domain table.
 */
class UserRoles extends TenantScopedTable {}
