<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Campaigns\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * Visits that came from a campaign (App\Core\Campaigns\CampaignVisits): table
 * campaign_visits (domain table, scoped by tenant), the source and the time only.
 */
class CampaignVisits extends TenantScopedTable {
}
