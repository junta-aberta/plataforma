<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Social\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * The freguesia's Facebook page (App\Core\Social\FacebookPage): table
 * facebook_pages (domain table, scoped by tenant), at most one row per
 * tenant, the page's token encrypted.
 */
class FacebookPages extends TenantScopedTable {
}
