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
use DateTimeImmutable;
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
 * Tone of the status badge (`.status-badge.is-<tone>`): info, warning,
 * success or danger.
 *
 * @return string
 */
    public function statusTone(): string {
        return InboxItems::TONES[(string)$this->status] ?? 'neutral';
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
 * The follow-up code as shown to people: "ABCDE-FGHJK" ('' without one).
 *
 * @return string
 */
    public function formattedFollowCode(): string {
        $code = (string)$this->get('follow_code');

        return $code === '' ? '' : implode('-', str_split($code, intdiv(strlen($code) + 1, 2)));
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
 * The deadline as the inbox shows it: `state` (`late`, `soon` for today and
 * tomorrow, `ok`, `none` without a deadline, `closed`) and `label` (pt-PT,
 * e.g. "Atrasado 3 dias", "Vence hoje", "Faltam 4 dias"), in calendar days.
 *
 * @param string|null $today Y-m-d (tests); default, today in the display timezone.
 * @return array{state: string, label: string}
 */
    public function deadline(?string $today = null): array {
        if (!$this->isOpen()) {
            return ['state' => 'closed', 'label' => $this->statusLabel()];
        }
        $due = $this->dueDate();
        if ($due === null) {
            return ['state' => 'none', 'label' => 'Sem prazo'];
        }
        $days = (int)(new DateTimeImmutable($today ?? BusinessDays::today()))->diff(new DateTimeImmutable($due))->format('%r%a');
        if ($days < 0) {
            return ['state' => 'late', 'label' => $days === -1 ? 'Atrasado 1 dia' : sprintf('Atrasado %d dias', -$days)];
        }
        if ($days === 0) {
            return ['state' => 'soon', 'label' => 'Vence hoje'];
        }
        if ($days === 1) {
            return ['state' => 'soon', 'label' => 'Vence amanhã'];
        }

        return ['state' => 'ok', 'label' => sprintf('Faltam %d dias', $days)];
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
