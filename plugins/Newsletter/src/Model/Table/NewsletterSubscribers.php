<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;
use Nata\ORM\Query;

/**
 * Who subscribed to the alerts and to the newsletter: table
 * newsletter_subscribers (domain table, scoped by tenant).
 */
class NewsletterSubscribers extends TenantScopedTable {

/**
 * The lists: key (the column) => [name (pt-PT), slug of the links].
 *
 * @var array<string, array{label: string, slug: string}>
 */
    public const LISTS = [
        'alerts' => ['label' => 'Alertas', 'slug' => 'alertas'],
        'newsletter' => ['label' => 'Newsletter', 'slug' => 'newsletter'],
    ];

/**
 * The subscriber with the token of a link, or null.
 *
 * @param string $token Token.
 * @return \Nata\ORM\Entity|null
 */
    public function byToken(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return $this->find()->where(['NewsletterSubscribers.token_hash' => hash('sha256', $token)])->first() ?: null;
    }

/**
 * The confirmed subscribers of a list.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options: `list` (LISTS key).
 * @return \Nata\ORM\Query
 */
    public function findOfList(Query $query, array $options): Query {
        $list = (string)($options['list'] ?? '');
        if (!isset(self::LISTS[$list])) {
            $list = 'alerts';
        }

        return $query
            ->where(['NewsletterSubscribers.confirmed_at IS NOT' => null, 'NewsletterSubscribers.' . $list => 1])
            ->order(['NewsletterSubscribers.id' => 'ASC']);
    }

/**
 * The list of a slug of the links, or null.
 *
 * @param string $slug Slug («alertas»).
 * @return string|null
 */
    public static function listBySlug(string $slug): ?string {
        foreach (self::LISTS as $list => $definition) {
            if ($definition['slug'] === $slug) {
                return $list;
            }
        }

        return null;
    }

}
