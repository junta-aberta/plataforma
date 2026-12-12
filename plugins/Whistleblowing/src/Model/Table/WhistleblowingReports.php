<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;
use Whistleblowing\Service\Reports;

/**
 * The reports of the junta's internal reporting channel: table
 * whistleblowing_reports (domain table, scoped by tenant), written by
 * Whistleblowing\Service\Reports.
 */
class WhistleblowingReports extends TenantScopedTable {

/**
 * The open reports (received or in analysis) or the concluded ones, newest
 * first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `closed` (bool).
 * @return \Nata\ORM\Query
 */
    public function findListed(Query $query, array $options): Query {
        $closed = !empty($options['closed']);

        return $query
            ->where(['WhistleblowingReports.status IN' => $closed ? [Reports::CLOSED, Reports::DISMISSED] : [Reports::RECEIVED, Reports::IN_PROGRESS]])
            ->order($closed ? ['WhistleblowingReports.closed_at' => 'DESC', 'WhistleblowingReports.id' => 'DESC'] : ['WhistleblowingReports.received_at' => 'ASC', 'WhistleblowingReports.id' => 'ASC']);
    }

}
