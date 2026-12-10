<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Model\Entity;

use Meetings\Model\Table\Meetings;
use Nata\ORM\Entity;

/**
 * An email subscription to the notices of the meetings.
 */
class MeetingSubscription extends Entity {

/**
 * The orgaos followed (known keys of Meetings::ORGAOS, in their order).
 *
 * @return array<int, string>
 */
    public function orgaoList(): array {
        $value = $this->get('orgaos');
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return array_values(array_intersect(array_keys(Meetings::ORGAOS), (array)$value));
    }

/**
 * The orgaos followed, after «reuniões»: «da Junta de Freguesia e da
 * Assembleia de Freguesia».
 *
 * @return string
 */
    public function orgaosSentence(): string {
        $names = array_map(fn (string $orgao) => 'da ' . Meetings::ORGAOS[$orgao], $this->orgaoList());

        return implode(' e ', $names);
    }

}
