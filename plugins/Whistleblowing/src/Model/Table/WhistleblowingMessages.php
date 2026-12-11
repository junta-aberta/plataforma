<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The messages between the junta and whoever reported: table
 * whistleblowing_messages (domain table, scoped by tenant).
 */
class WhistleblowingMessages extends TenantScopedTable {

}
