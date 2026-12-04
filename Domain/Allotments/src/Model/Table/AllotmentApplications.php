<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Applications to the community gardens (the waiting lists and, with a plot,
 * the assignments): table allotment_applications (domain table, scoped by
 * tenant).
 */
class AllotmentApplications extends TenantScopedTable {

/**
 * Type of the applications in the inbox.
 *
 * @var string
 */
    public const INBOX_TYPE = 'allotments';

/**
 * The confirmed applications (they reached the junta), in order of arrival.
 * Option garden_id: only those of a garden.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findConfirmed(Query $query, array $options): Query {
        $query->where(['AllotmentApplications.confirmed_at IS NOT' => null]);
        if (isset($options['garden_id'])) {
            $query->andWhere(['AllotmentApplications.garden_id' => (int)$options['garden_id']]);
        }

        return $query->order(['AllotmentApplications.confirmed_at' => 'ASC', 'AllotmentApplications.id' => 'ASC']);
    }

/**
 * The current assignments (a plot not released). Option garden_id.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findHolding(Query $query, array $options): Query {
        $query->where(['AllotmentApplications.plot_id IS NOT' => null, 'AllotmentApplications.released_on IS' => null]);
        if (isset($options['garden_id'])) {
            $query->andWhere(['AllotmentApplications.garden_id' => (int)$options['garden_id']]);
        }

        return $query;
    }

/**
 * The application with the token of a follow-up link, or null.
 *
 * @param string $token Token.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['AllotmentApplications.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

/**
 * The application holding a plot, or null.
 *
 * @param int $plotId Plot.
 * @return \Nata\ORM\Entity|null
 */
    public function holderOf(int $plotId): ?Entity {
        return $this->find('holding')->andWhere(['AllotmentApplications.plot_id' => $plotId])->first() ?: null;
    }

}
