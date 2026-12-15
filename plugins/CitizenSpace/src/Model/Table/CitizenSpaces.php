<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace CitizenSpace\Model\Table;

use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * The Espaço Cidadão of the junta: table citizen_spaces (domain table, scoped
 * by tenant, one row per freguesia). The logo of the network is the same for
 * every junta: a file of the installation (CitizenSpaces::LOGO_KEY), never of
 * the junta.
 */
class CitizenSpaces extends TenantScopedTable {

/**
 * Key of the logo of the network (App\Core\Installation\InstallationFiles).
 *
 * @var string
 */
    public const LOGO_KEY = 'citizen_space.logo';

/**
 * Key of its special days (App\Core\Hours\OpeningHours).
 *
 * @var string
 */
    public const SCHEDULE_KEY = 'citizen-space';

/**
 * The published Espaço Cidadão.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query->where(['CitizenSpaces.published' => 1]);
    }

/**
 * The Espaço Cidadão of the freguesia, published or not, or null.
 *
 * @return \Nata\ORM\Entity|null
 */
    public function current(): ?Entity {
        return $this->find()->order(['CitizenSpaces.id' => 'ASC'])->first();
    }

/**
 * Its own opening hours (the week, the note and its special days), set or not.
 *
 * @param \Nata\ORM\Entity $space Espaço Cidadão.
 * @return \App\Core\Hours\OpeningHours
 */
    public static function ownHours(Entity $space): OpeningHours {
        return new OpeningHours(self::SCHEDULE_KEY, $space->get('opening_hours'), $space->get('opening_hours_note'));
    }

/**
 * The hours shown: its own or, without a week of its own, those of the junta
 * (with the junta's special days: it closes when the junta closes).
 *
 * @param \Nata\ORM\Entity $space Espaço Cidadão.
 * @return \App\Core\Hours\OpeningHours
 */
    public static function openingHours(Entity $space): OpeningHours {
        $own = self::ownHours($space);

        return $own->isSet() ? $own : TenantContext::current()->openingHours();
    }

}
