<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Shortcuts\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The pages to create something opened by each account (App\Core\Shortcuts\
 * Shortcuts): table shortcut_uses (domain table, scoped by tenant).
 */
class ShortcutUses extends TenantScopedTable {
}
