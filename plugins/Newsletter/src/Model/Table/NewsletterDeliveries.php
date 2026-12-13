<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * To whom an issue already went: table newsletter_deliveries (domain table,
 * scoped by tenant), one row per issue and subscriber, never two.
 */
class NewsletterDeliveries extends TenantScopedTable {

}
