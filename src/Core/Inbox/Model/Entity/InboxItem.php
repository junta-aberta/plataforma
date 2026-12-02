<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox\Model\Entity;

use App\Core\Calendar\BusinessDays;
use App\Core\Inbox\InboxTypes;
use App\Core\Inbox\Model\Table\InboxItems;
use DateTimeInterface;
use Nata\ORM\Entity;

/**
 * A request in the inbox.
 */
class InboxItem extends Entity {

/**
 * Status label for the junta (pt-PT).
 *
 * @return string
 */
    public function statusLabel(): string {
        return InboxItems::LABELS[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Status label for the person who asked (pt-PT).
 *
 * @return string
 */
    public function publicStatusLabel(): string {
        return InboxItems::PUBLIC_LABELS[(string)$this->status] ?? (string)$this->status;
    }

/**
 * Whether it is still open.
 *
 * @return bool
 */
    public function isOpen(): bool {
        return in_array((string)$this->status, InboxItems::OPEN, true);
    }

/**
 * Deadline as Y-m-d, or null.
 *
 * @return string|null
 */
    public function dueDate(): ?string {
        $due = $this->get('due_on');
        if ($due instanceof DateTimeInterface) {
            return $due->format('Y-m-d');
        }

        return $due === null || $due === '' ? null : substr((string)$due, 0, 10);
    }

/**
 * Whether an open request is past its deadline.
 *
 * @return bool
 */
    public function isOverdue(): bool {
        $due = $this->dueDate();

        return $this->isOpen() && $due !== null && $due < BusinessDays::today();
    }

/**
 * Name of its type (pt-PT).
 *
 * @return string
 */
    public function typeLabel(): string {
        return InboxTypes::label((string)$this->type);
    }

/**
 * Its page in the management area (the module's page of the request).
 *
 * @return string
 */
    public function adminPath(): string {
        return InboxTypes::adminPath((string)$this->type, (int)$this->source_id);
    }

}
