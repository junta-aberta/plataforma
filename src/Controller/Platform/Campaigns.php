<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Core\Campaigns\CampaignVisits;

/**
 * Visits that came from a campaign (a flyer's QR code: ?utm_source=flyer-v1),
 * in every freguesia: per source, per day and the latest ones, with the time.
 * Read with the global authorization (recorded in the audit_log).
 */
class Campaigns extends App {

/**
 * The report of the campaign visits.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Campanhas');
        $this->set([
            'report' => CampaignVisits::report($this->_authorization(), time()),
            'report_days' => CampaignVisits::REPORT_DAYS,
            'report_latest' => CampaignVisits::REPORT_LATEST,
        ]);
    }

}
