<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Per-module permissions of each user (e.g. acao_social/view), required for sensitive data on top of the role. Domain table.
 */
class UserPermissions extends TenantScopedTable {}
