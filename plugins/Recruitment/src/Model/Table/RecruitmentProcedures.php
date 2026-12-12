<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Recruitment\Model\Table;

use App\Core\Calendar\BusinessDays;
use App\Core\Tenancy\TenantScopedTable;
use DateTimeInterface;
use Nata\ORM\Query;

/**
 * Procedimentos concursais of the junta: table recruitment_procedures
 * (domain table, scoped by tenant). Public only when published; a completed
 * or cancelled one stays on the site with its documents.
 */
class RecruitmentProcedures extends TenantScopedTable {

/**
 * Kinds of employment: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const EMPLOYMENT = [
        'indefinite' => 'Contrato por tempo indeterminado',
        'fixed_term' => 'Contrato a termo resolutivo certo',
        'uncertain_term' => 'Contrato a termo resolutivo incerto',
    ];

/**
 * Stages set by the junta: stored value => label (pt-PT). While in progress,
 * the public status follows the dates of the applications
 * (RecruitmentProcedure::status()).
 *
 * @var array<string, string>
 */
    public const STAGES = [
        'in_progress' => 'Em curso',
        'completed' => 'Concluído',
        'cancelled' => 'Cancelado',
    ];

/**
 * Published procedures.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query->where(['RecruitmentProcedures.published' => 1]);
    }

/**
 * Published procedures in progress whose applications have not ended (open
 * or about to open), the soonest deadline first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`today`: Y-m-d, for tests).
 * @return \Nata\ORM\Query
 */
    public function findOpen(Query $query, array $options): Query {
        return $query
            ->where([
                'RecruitmentProcedures.published' => 1,
                'RecruitmentProcedures.stage' => 'in_progress',
                'RecruitmentProcedures.applications_until >=' => (string)($options['today'] ?? BusinessDays::today()),
            ])
            ->order(['RecruitmentProcedures.applications_until' => 'ASC', 'RecruitmentProcedures.id' => 'ASC']);
    }

/**
 * The other published procedures (applications ended, completed or
 * cancelled), the latest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`today`: Y-m-d, for tests).
 * @return \Nata\ORM\Query
 */
    public function findPrevious(Query $query, array $options): Query {
        $today = (string)($options['today'] ?? BusinessDays::today());

        return $query
            ->where([
                'RecruitmentProcedures.published' => 1,
                'OR' => [
                    'RecruitmentProcedures.stage !=' => 'in_progress',
                    'RecruitmentProcedures.applications_until <' => $today,
                ],
            ])
            ->order(['RecruitmentProcedures.applications_until' => 'DESC', 'RecruitmentProcedures.id' => 'DESC']);
    }

/**
 * A date column as Y-m-d.
 *
 * @param mixed $value Date or string.
 * @return string
 */
    public static function ymd(mixed $value): string {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : substr((string)$value, 0, 10);
    }

}
