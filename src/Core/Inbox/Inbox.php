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
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Mail\TenantMail;
use Nata\ORM\Entity;
use Nata\ORM\Query;
use Nata\ORM\TableRegistry;

/**
 * The inbox (caixa de pedidos) of the junta: every request that reached it,
 * whatever its module, with the same statuses, assignee, deadline and answer.
 * A module opens the request when it reaches the junta (open()) and removes
 * it when it deletes its row (remove()); the staff follows it up with
 * update(), which tells the person when the status or the answer changes.
 */
class Inbox {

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
        ]);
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
 * Saves the follow-up of a request and tells the person when the status or
 * the answer changed.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param array $data status, assignee_id, due_on, response, internal_notes, external_reference.
 * @return array<string, string> Field => error (pt-PT); empty when saved.
 */
    public static function update(Entity $item, array $data): array {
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
        $previousResponse = trim((string)$item->response);
        $response = trim((string)($data['response'] ?? ''));
        $isClosed = in_array($status, InboxItems::CLOSED, true);
        $internalNotes = trim((string)($data['internal_notes'] ?? ''));
        $item->set([
            'status' => $status,
            'assignee_id' => $assigneeId > 0 ? $assigneeId : null,
            'due_on' => $dueOn === '' ? null : $dueOn,
            'response' => $response === '' ? null : $response,
            'internal_notes' => $internalNotes === '' ? null : $internalNotes,
            'external_reference' => $externalReference === '' ? null : $externalReference,
            'closed_at' => $isClosed ? ($item->closed_at ?? gmdate('Y-m-d H:i:s')) : null,
        ]);
        TableRegistry::get('Inbox.InboxItems')->save($item);

        $responseChanged = $response !== '' && $response !== $previousResponse;
        if ($status !== $previousStatus || $responseChanged) {
            self::notify($item, $responseChanged);
        }

        return [];
    }

/**
 * Changes only the status (e.g. a module's action that closes the request,
 * like issuing a document), with the same email to the person. The guard of
 * the type is not asked: the module's action is the check.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param string $status New status.
 * @param array<int, string> $paragraphs More paragraphs for the email (pt-PT).
 * @return void
 */
    public static function setStatus(Entity $item, string $status, array $paragraphs = []): void {
        if ((string)$item->status === $status) {
            return;
        }
        $item->set([
            'status' => $status,
            'closed_at' => in_array($status, InboxItems::CLOSED, true) ? ($item->closed_at ?? gmdate('Y-m-d H:i:s')) : null,
        ]);
        TableRegistry::get('Inbox.InboxItems')->save($item);
        self::notify($item, false, $paragraphs);
    }

/**
 * Email to the person who asked: the new status and, when it changed, the
 * answer; the link of the request's page for an account.
 *
 * @param \Nata\ORM\Entity $item Request.
 * @param bool $withResponse Whether to include the answer.
 * @param array<int, string> $extra More paragraphs (pt-PT).
 * @return void
 */
    public static function notify(Entity $item, bool $withResponse, array $extra = []): void {
        $paragraphs = [
            sprintf('Olá %s,', $item->name),
            sprintf('%s («%s») está agora: %s.', $item->reference, $item->title, $item->publicStatusLabel()),
        ];
        if ((string)$item->status === InboxItems::FORWARDED && $item->external_reference) {
            $paragraphs[] = 'Foi encaminhado: ' . $item->external_reference . '.';
        }
        if ($withResponse && trim((string)$item->response) !== '') {
            $paragraphs[] = 'Resposta da junta:' . "\n" . trim((string)$item->response);
        }
        array_push($paragraphs, ...$extra);
        $button = null;
        if ($item->follow_path) {
            $button = ['label' => 'Ver o pedido', 'url' => TenantMail::url((string)$item->follow_path)];
        } else {
            $paragraphs[] = 'Pode acompanhá-lo no link do primeiro email que recebeu.';
        }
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
