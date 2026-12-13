<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Inbox;

use App\Core\Auth\Roles;
use App\Core\Auth\StaffAccounts;
use App\Core\Calendar\BusinessDays;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Mail\TenantMail;
use Nata\ORM\Entity;
use Nata\ORM\Query;
use Nata\ORM\TableRegistry;

/**
 * The inbox (caixa de pedidos) of the junta: every request that reached it,
 * whatever its module, with the same statuses, assignee, deadline and history.
 * A module opens the request when it reaches the junta (open()) and removes
 * it when it deletes its row (remove()); the staff follows it up with
 * update(), which tells the person when the status changes, writes to the
 * person with reply() and adds internal notes with addNote(). Everything goes
 * to the history (inbox_events, history()).
 */
class Inbox {

/**
 * Public page where a person follows a request with its code and email.
 *
 * @var string
 */
    public const LOOKUP_PATH = '/consultar-pedido';

/**
 * Puts a request in the inbox (status 'new'). The deadline counts the
 * business days from today.
 *
 * @param string $type Type (InboxTypes).
 * @param int $sourceId Module's row.
 * @param array $data reference, title, name, email; optionally user_id,
 *   follow_path, permission ('module/permission'), response_days.
 * @return \Nata\ORM\Entity The request in the inbox.
 */
    public static function open(string $type, int $sourceId, array $data): Entity {
        $existing = self::forSource($type, $sourceId);
        if ($existing !== null) {
            return $existing;
        }
        $days = (int)($data['response_days'] ?? 0);

        return TableRegistry::get('Inbox.InboxItems')->save([
            'type' => $type,
            'source_id' => $sourceId,
            'reference' => mb_substr((string)$data['reference'], 0, 60),
            'title' => mb_substr((string)$data['title'], 0, 255),
            'status' => InboxItems::NEW,
            'due_on' => $days > 0 ? (new BusinessDays())->add(BusinessDays::today(), $days) : null,
            'permission' => $data['permission'] ?? null,
            'user_id' => isset($data['user_id']) ? (int)$data['user_id'] : null,
            'name' => mb_substr((string)$data['name'], 0, 150),
            'email' => (string)$data['email'],
            'follow_path' => $data['follow_path'] ?? null,
            'follow_code' => self::_unusedFollowCode(),
        ]);
    }

/**
 * The follow-up code of a request, as shown to people ("ABCDE-FGHJK"). A
 * request that reached the junta before the codes gets one now.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @return string
 */
    public static function followCode(Entity $item): string {
        if ((string)$item->follow_code === '') {
            $table = TableRegistry::get('Inbox.InboxItems');
            // Only if it still has none: two pages at once keep the same code.
            $table->updateAll(['follow_code' => self::_unusedFollowCode()], ['id' => (int)$item->id, 'follow_code IS' => null]);
            $saved = $table->find()->where(['InboxItems.id' => (int)$item->id])->first();
            $item->set('follow_code', $saved === null ? null : $saved->follow_code);
        }

        return $item->formattedFollowCode();
    }

/**
 * The sentence of the emails that tells the person how to follow the request
 * with its code (pt-PT).
 *
 * @param \Nata\ORM\Entity $item Request.
 * @return string
 */
    public static function followSentence(Entity $item): string {
        return sprintf('Para acompanhar o pedido, use o código %s, com o seu email, em %s.', self::followCode($item), TenantMail::url(self::LOOKUP_PATH));
    }

/**
 * What the person sees of the history of a request, oldest first: its
 * receipt, the changes of status and the messages of the junta (never the
 * internal notes, the assignee nor who did it). Each one has `at` (UTC),
 * `text` (pt-PT) and `body` (a message, or null).
 *
 * @param \Nata\ORM\Entity $item Request.
 * @return array<int, array{at: mixed, text: string, body: string|null}>
 */
    public static function publicHistory(Entity $item): array {
        $history = [['at' => $item->created, 'text' => 'Pedido recebido pela junta', 'body' => null]];
        $events = TableRegistry::get('Inbox.InboxEvents')->find()
            ->where(['InboxEvents.inbox_item_id' => (int)$item->id, 'InboxEvents.kind IN' => [InboxEvents::STATUS, InboxEvents::MESSAGE]])
            ->order(['InboxEvents.created' => 'ASC', 'InboxEvents.id' => 'ASC'])
            ->toArray();
        foreach ($events as $event) {
            if ((string)$event->kind === InboxEvents::STATUS) {
                $label = InboxItems::PUBLIC_LABELS[(string)$event->status] ?? (string)$event->status;
                $history[] = ['at' => $event->created, 'text' => sprintf('Passou a «%s»', $label), 'body' => null];
            } else {
                $history[] = ['at' => $event->created, 'text' => 'Mensagem da junta', 'body' => (string)$event->body];
            }
        }

        return $history;
    }

/**
 * The request of a module's row, or null.
 *
 * @param string $type Type.
 * @param int $sourceId Module's row.
 * @return \Nata\ORM\Entity|null
 */
    public static function forSource(string $type, int $sourceId): ?Entity {
        return TableRegistry::get('Inbox.InboxItems')->find()->where([
            'InboxItems.type' => $type,
            'InboxItems.source_id' => $sourceId,
        ])->first() ?: null;
    }

/**
 * Removes the request of a module's row (the module deleted it).
 *
 * @param string $type Type.
 * @param int $sourceId Module's row.
 * @return void
 */
    public static function remove(string $type, int $sourceId): void {
        TableRegistry::get('Inbox.InboxItems')->deleteAll(['type' => $type, 'source_id' => $sourceId]);
    }

/**
 * Saves the follow-up of a request (status, assignee, deadline, where it was
 * forwarded) and tells the person when the status changed. The changes of
 * status and of assignee go to the history.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param array $data status, assignee_id, due_on, external_reference.
 * @param int|null $userId Who saves it (null: the platform).
 * @return array<string, string> Field => error (pt-PT); empty when saved.
 */
    public static function update(Entity $item, array $data, ?int $userId = null): array {
        $status = (string)($data['status'] ?? '');
        if (!isset(InboxItems::LABELS[$status])) {
            return ['status' => 'Escolha um estado.'];
        }
        $assigneeId = (int)($data['assignee_id'] ?? 0);
        if ($assigneeId > 0 && !isset(self::assignees()[$assigneeId])) {
            return ['assignee_id' => 'Escolha alguém da junta.'];
        }
        $dueOn = trim((string)($data['due_on'] ?? ''));
        if ($dueOn !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dueOn, $parts) || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))) {
            return ['due_on' => 'Escreva uma data válida.'];
        }
        $externalReference = trim((string)($data['external_reference'] ?? ''));
        if ($status === InboxItems::FORWARDED && $externalReference === '') {
            return ['external_reference' => 'Indique para onde foi encaminhado ou a referência no outro sistema.'];
        }
        if ($status !== (string)$item->status) {
            $refusal = InboxTypes::refusal($item, $status);
            if ($refusal !== null) {
                return ['status' => $refusal];
            }
        }

        $previousStatus = (string)$item->status;
        $previousAssigneeId = (int)$item->assignee_id;
        $isClosed = in_array($status, InboxItems::CLOSED, true);
        $item->set([
            'status' => $status,
            'assignee_id' => $assigneeId > 0 ? $assigneeId : null,
            'due_on' => $dueOn === '' ? null : $dueOn,
            'external_reference' => $externalReference === '' ? null : $externalReference,
            'closed_at' => $isClosed ? ($item->closed_at ?? gmdate('Y-m-d H:i:s')) : null,
        ]);
        TableRegistry::get('Inbox.InboxItems')->save($item);

        if ($assigneeId !== $previousAssigneeId) {
            self::record($item, InboxEvents::ASSIGNEE, $userId, ['assignee_id' => $assigneeId > 0 ? $assigneeId : null]);
        }
        if ($status !== $previousStatus) {
            self::notify($item);
            self::record($item, InboxEvents::STATUS, $userId, ['status' => $status, 'emailed' => true]);
            InboxTypes::statusChanged($item, $previousStatus);
        }

        return [];
    }

/**
 * Changes only the status (e.g. a module's action that closes the request,
 * like assigning a stall), with the same email to the person, and records it
 * in the history. The guard of the type is not asked: the module's action is
 * the check.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $status New status.
 * @param array<int, string> $paragraphs More paragraphs for the email (pt-PT).
 * @param int|null $userId Who did it (null: the platform).
 * @return void
 */
    public static function setStatus(Entity $item, string $status, array $paragraphs = [], ?int $userId = null): void {
        if ((string)$item->status === $status) {
            return;
        }
        $previousStatus = (string)$item->status;
        $item->set([
            'status' => $status,
            'closed_at' => in_array($status, InboxItems::CLOSED, true) ? ($item->closed_at ?? gmdate('Y-m-d H:i:s')) : null,
        ]);
        TableRegistry::get('Inbox.InboxItems')->save($item);
        self::notify($item, $paragraphs);
        self::record($item, InboxEvents::STATUS, $userId, ['status' => $status, 'emailed' => true]);
        InboxTypes::statusChanged($item, $previousStatus);
    }

/**
 * Takes a request that nobody deals with ("Atribuir a mim"), never over
 * someone else: only while it has no assignee.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param int $userId Who takes it.
 * @return bool Whether it is now theirs.
 */
    public static function assignTo(Entity $item, int $userId): bool {
        $updated = TableRegistry::get('Inbox.InboxItems')->updateAll(['assignee_id' => $userId], ['id' => (int)$item->id, 'assignee_id IS' => null]);
        if ($updated < 1) {
            return false;
        }
        $item->set('assignee_id', $userId);
        self::record($item, InboxEvents::ASSIGNEE, $userId, ['assignee_id' => $userId]);

        return true;
    }

/**
 * Emails a message of the junta to the person, now, and records it in the
 * history. It is also the last answer, shown on the person's page of the
 * request.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $message Message (plain text).
 * @param int $userId Who sends it.
 * @return void
 */
    public static function reply(Entity $item, string $message, int $userId): void {
        $message = trim($message);
        $item->set('response', $message);
        TableRegistry::get('Inbox.InboxItems')->save($item);

        $paragraphs = [
            sprintf('Olá %s,', $item->name),
            sprintf('A junta escreveu-lhe sobre %s («%s»):', $item->reference, $item->title),
            $message,
        ];
        $paragraphs[] = self::followSentence($item);
        $button = $item->follow_path ? ['label' => 'Ver o pedido', 'url' => TenantMail::url((string)$item->follow_path)] : null;
        TenantMail::send(self::recipient($item), sprintf('%s: mensagem da junta', $item->reference), $paragraphs, $button);
        self::record($item, InboxEvents::MESSAGE, $userId, ['body' => $message, 'emailed' => true]);
    }

/**
 * Adds an internal note (only for the junta) to the history.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $note Note (plain text).
 * @param int $userId Who writes it.
 * @return void
 */
    public static function addNote(Entity $item, string $note, int $userId): void {
        self::record($item, InboxEvents::NOTE, $userId, ['body' => trim($note)]);
    }

/**
 * Adds an entry to the history of a request (no email: whoever calls it sends
 * one, if any).
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $kind InboxEvents::STATUS, ASSIGNEE, MESSAGE, NOTE or ACTION.
 * @param int|null $userId Who did it (null: the platform).
 * @param array $data status, assignee_id, body (pt-PT for an action), emailed.
 * @return void
 */
    public static function record(Entity $item, string $kind, ?int $userId, array $data = []): void {
        TableRegistry::get('Inbox.InboxEvents')->save([
            'inbox_item_id' => (int)$item->id,
            'user_id' => $userId,
            'kind' => $kind,
            'status' => $data['status'] ?? null,
            'assignee_id' => $data['assignee_id'] ?? null,
            'body' => isset($data['body']) ? (string)$data['body'] : null,
            'emailed' => empty($data['emailed']) ? 0 : 1,
        ]);
    }

/**
 * The history of a request, oldest first: its receipt, then each entry.
 * Each one has `at` (UTC), `who`, `text` (pt-PT), `body` (a message or a note,
 * or null), `kind` ('received' or an InboxEvents kind) and `emailed`.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @return array<int, array{at: mixed, who: string, text: string, body: string|null, kind: string, emailed: bool}>
 */
    public static function history(Entity $item): array {
        $events = TableRegistry::get('Inbox.InboxEvents')->find()
            ->where(['InboxEvents.inbox_item_id' => (int)$item->id])
            ->order(['InboxEvents.created' => 'ASC', 'InboxEvents.id' => 'ASC'])
            ->toArray();
        $userIds = [];
        foreach ($events as $event) {
            $userIds[(int)$event->user_id] = true;
            $userIds[(int)$event->assignee_id] = true;
        }
        unset($userIds[0]);
        $names = [];
        if ($userIds !== []) {
            foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => array_keys($userIds)])->toArray() as $user) {
                $names[(int)$user->id] = (string)$user->name;
            }
        }

        $history = [[
            'at' => $item->created,
            'who' => (string)$item->name,
            'text' => 'Pedido recebido',
            'body' => null,
            'kind' => 'received',
            'emailed' => false,
        ]];
        foreach ($events as $event) {
            $assignee = $names[(int)$event->assignee_id] ?? null;
            $text = match ((string)$event->kind) {
                InboxEvents::STATUS => sprintf('Mudou o estado para «%s»', InboxItems::LABELS[(string)$event->status] ?? (string)$event->status),
                InboxEvents::ASSIGNEE => $assignee === null ? 'Deixou o pedido sem responsável' : ((int)$event->assignee_id === (int)$event->user_id ? 'Ficou responsável pelo pedido' : sprintf('Passou o pedido a %s', $assignee)),
                InboxEvents::MESSAGE => 'Enviou uma mensagem ao freguês',
                InboxEvents::NOTE => 'Escreveu uma nota interna',
                default => (string)$event->body,
            };
            $history[] = [
                'at' => $event->created,
                'who' => $names[(int)$event->user_id] ?? 'Junta Aberta',
                'text' => $text,
                'body' => in_array((string)$event->kind, [InboxEvents::MESSAGE, InboxEvents::NOTE], true) ? (string)$event->body : null,
                'kind' => (string)$event->kind,
                'emailed' => (bool)$event->emailed,
            ];
        }

        return $history;
    }

/**
 * Email to the person who asked: the new status and, for an account, the link
 * of the request's page.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param array<int, string> $extra More paragraphs (pt-PT).
 * @return void
 */
    public static function notify(Entity $item, array $extra = []): void {
        $paragraphs = [
            sprintf('Olá %s,', $item->name),
            sprintf('%s («%s») está agora: %s.', $item->reference, $item->title, $item->publicStatusLabel()),
        ];
        if ((string)$item->status === InboxItems::FORWARDED && $item->external_reference) {
            $paragraphs[] = 'Foi encaminhado: ' . $item->external_reference . '.';
        }
        array_push($paragraphs, ...$extra);
        $paragraphs[] = self::followSentence($item);
        $button = $item->follow_path ? ['label' => 'Ver o pedido', 'url' => TenantMail::url((string)$item->follow_path)] : null;
        TenantMail::send(self::recipient($item), sprintf('%s: %s', $item->reference, $item->publicStatusLabel()), $paragraphs, $button);
    }

/**
 * Email of the person: the account's current one, else the confirmed one.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @return string
 */
    public static function recipient(Entity $item): string {
        if ($item->user_id) {
            $user = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => (int)$item->user_id])->first();
            if ($user !== null) {
                return (string)$user->email;
            }
        }

        return (string)$item->email;
    }

/**
 * Accounts of the junta that can deal with requests: id => name.
 *
 * @return array<int, string>
 */
    public static function assignees(): array {
        $userIds = [];
        foreach (TableRegistry::get('Auth.UserRoles')->find()->where(['UserRoles.role IN' => Roles::MANAGEMENT])->toArray() as $role) {
            $userIds[(int)$role->user_id] = true;
        }
        if ($userIds === []) {
            return [];
        }
        $assignees = [];
        foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => array_keys($userIds), 'Users.active' => 1])->order(['Users.name' => 'ASC'])->toArray() as $user) {
            $assignees[(int)$user->id] = (string)$user->name;
        }

        return $assignees;
    }

/**
 * Requests a user may see: of a type whose feature is on and without a
 * permission or with one the user has.
 *
 * @param int $userId User (management role).
 * @return \Nata\ORM\Query
 */
    public static function visibleTo(int $userId): Query {
        $types = array_keys(InboxTypes::enabled()) ?: [''];
        $permissions = StaffAccounts::permissionsOf($userId);
        $conditions = ['InboxItems.permission IS' => null];
        if ($permissions !== []) {
            $conditions = ['OR' => [['InboxItems.permission IS' => null], ['InboxItems.permission IN' => $permissions]]];
        }

        return TableRegistry::get('Inbox.InboxItems')->find()
            ->where(['InboxItems.type IN' => $types])
            ->andWhere($conditions);
    }

/**
 * A follow-up code no request of the tenant has yet.
 *
 * @return string
 */
    private static function _unusedFollowCode(): string {
        $table = TableRegistry::get('Inbox.InboxItems');
        do {
            $code = InboxItems::newFollowCode();
        } while ($table->exists(['InboxItems.follow_code' => $code]));

        return $code;
    }

/**
 * Whether a user may see a request.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param int $userId User (management role).
 * @return bool
 */
    public static function canSee(Entity $item, int $userId): bool {
        return isset(InboxTypes::enabled()[(string)$item->type])
            && ($item->permission === null || in_array((string)$item->permission, StaffAccounts::permissionsOf($userId), true));
    }

/**
 * Number of requests of a type with some statuses (e.g. for a module's public
 * figures), optionally closed since a moment.
 *
 * @param string $type Type.
 * @param array<int, string> $statuses Statuses.
 * @param string|null $closedSince Y-m-d H:i:s (UTC), or null.
 * @return int
 */
    public static function count(string $type, array $statuses, ?string $closedSince = null): int {
        $query = TableRegistry::get('Inbox.InboxItems')->find()->where([
            'InboxItems.type' => $type,
            'InboxItems.status IN' => $statuses,
        ]);
        if ($closedSince !== null) {
            $query->andWhere(['InboxItems.closed_at >=' => $closedSince]);
        }

        return $query->count();
    }

}
