<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Newsletter\Model\Entity;

use Nata\ORM\Entity;
use Newsletter\Model\Table\NewsletterSubscribers;

/**
 * A subscriber of the alerts and of the newsletter. The Notify sends to it
 * (it has an email).
 */
class NewsletterSubscriber extends Entity {

/**
 * The names of the lists it receives: «os alertas e a newsletter».
 *
 * @return string
 */
    public function listsSentence(): string {
        $names = [];
        if ((int)$this->get('alerts') === 1) {
            $names[] = 'os alertas';
        }
        if ((int)$this->get('newsletter') === 1) {
            $names[] = 'a newsletter';
        }

        return $names === [] ? 'nada' : implode(' e ', $names);
    }

/**
 * The lists it receives (NewsletterSubscribers::LISTS keys).
 *
 * @return array<int, string>
 */
    public function lists(): array {
        return array_values(array_filter(array_keys(NewsletterSubscribers::LISTS), fn (string $list) => (int)$this->get($list) === 1));
    }

}
