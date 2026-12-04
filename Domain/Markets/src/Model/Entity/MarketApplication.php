<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Model\Entity;

use Domain\Markets\Model\Table\Markets;
use Nata\ORM\Entity;

/**
 * A vendor's application to a market.
 */
class MarketApplication extends Entity {

/**
 * Label of what is sold (pt-PT).
 *
 * @return string
 */
    public function productLabel(): string {
        return Markets::PRODUCTS[(string)$this->product] ?? (string)$this->product;
    }

/**
 * Number as shown to people ("Candidatura n.º 12").
 *
 * @return string
 */
    public function reference(): string {
        return sprintf('Candidatura n.º %d', (int)$this->number);
    }

}
