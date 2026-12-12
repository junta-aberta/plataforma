<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace AcaoSocial\Model\Entity;

use AcaoSocial\Model\Table\AcaoSocialHouseholds;
use AcaoSocial\Service\Households;
use Nata\ORM\Entity;

/**
 * A process of the acao social: a household.
 */
class AcaoSocialHousehold extends Entity {

/**
 * The state as written.
 *
 * @return string
 */
    public function statusLabel(): string {
        return AcaoSocialHouseholds::STATUSES[(string)$this->get('status')] ?? (string)$this->get('status');
    }

/**
 * The other members of the household.
 *
 * @return array<int, array{name: string, relationship: string, birth_year: int|null}>
 */
    public function memberList(): array {
        return Households::members($this->get('members'));
    }

/**
 * How many people the household has (the holder and the members).
 *
 * @return int
 */
    public function size(): int {
        return 1 + count($this->memberList());
    }

/**
 * Whether it is open and its review day has come.
 *
 * @param string $today Today (Y-m-d).
 * @return bool
 */
    public function isReviewDue(string $today): bool {
        return (string)$this->get('status') === AcaoSocialHouseholds::OPEN && $this->get('review_on') !== null && Households::ymd($this->get('review_on')) <= $today;
    }

}
