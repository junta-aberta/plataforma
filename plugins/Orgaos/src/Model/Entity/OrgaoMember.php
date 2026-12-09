<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Orgaos\Model\Entity;

use Orgaos\Model\Table\OrgaoMembers;
use Nata\ORM\Entity;

/**
 * A member of the executivo or of the assembleia in a term.
 */
class OrgaoMember extends Entity {

/**
 * Name of the orgao (pt-PT).
 *
 * @return string
 */
    public function orgaoLabel(): string {
        return OrgaoMembers::ORGAOS[(string)$this->orgao] ?? (string)$this->orgao;
    }

}
