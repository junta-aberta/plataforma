<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Giveaways\Model\Table;

use App\Core\Calendar\BusinessDays;
use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Objects offered by residents ("Dar e receber"): table giveaway_items
 * (domain table, scoped by tenant). The photo of an offer is the association
 * 'Photos' (App\Core\Files\Photos).
 */
class GiveawayItems extends TenantScopedTable {

/**
 * The photo of an offer (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * Kinds of objects: stored value => label (pt-PT). The same for every junta.
 *
 * @var array<string, string>
 */
    public const CATEGORIES = [
        'furniture' => 'Móveis',
        'appliances' => 'Eletrodomésticos',
        'clothing' => 'Roupa e calçado',
        'children' => 'Bebé e criança',
        'books' => 'Livros e música',
        'house' => 'Casa e cozinha',
        'garden' => 'Jardim e horta',
        'tools' => 'Ferramentas',
        'other' => 'Outros',
    ];

/**
 * States of an offer: stored value => label (pt-PT).
 *
 * @var array<string, string>
 */
    public const STATUSES = [
        'available' => 'Disponível',
        'reserved' => 'Reservado',
        'given' => 'Já foi dado',
    ];

/**
 * The offers on the site: not hidden, not given, not expired; newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where([
                'GiveawayItems.hidden_at IS' => null,
                'GiveawayItems.status IN' => ['available', 'reserved'],
                'GiveawayItems.expires_on >=' => BusinessDays::today(),
            ])
            ->contain([Photos::ASSOCIATION])
            ->order(['GiveawayItems.created' => 'DESC', 'GiveawayItems.id' => 'DESC']);
    }

/**
 * The offers of an account, newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (user_id).
 * @return \Nata\ORM\Query
 */
    public function findOfUser(Query $query, array $options): Query {
        return $query
            ->where(['GiveawayItems.user_id' => (int)($options['user_id'] ?? 0)])
            ->order(['GiveawayItems.created' => 'DESC', 'GiveawayItems.id' => 'DESC']);
    }

}
