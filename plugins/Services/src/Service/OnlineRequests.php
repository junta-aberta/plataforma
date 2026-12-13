<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Service;

use App\Core\Auth\Email;
use App\Core\Content\Outcomes;
use App\Core\Content\Sequence;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Services\Form\ServiceRequest\Main as RequestForm;
use Services\Model\Table\ServiceRequestFiles;
use Services\Model\Table\ServiceRequests;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The online request of a service: saved with its answers, witnesses and
 * documents; from an account it reaches the junta at once, without one only
 * when the email is confirmed through the emailed link (like the contact form).
 * Then it is followed up in the inbox, which tells the fregues when the status
 * changes; the checks made at the counter (identity, witnesses) are recorded
 * here and are needed before the request is done.
 */
class OnlineRequests {

/**
 * Saves a request.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array $data Data of the form (ServiceRequest/Main).
 * @param \App\Core\Files\Uploads $attachments Accepted documents.
 * @param \Nata\ORM\Entity|null $user Logged-in account (null: email to confirm).
 * @return array{request: \Nata\ORM\Entity, token: string|null} The request and, without an account, the token of its link.
 */
    public function submit(Entity $service, array $fields, array $data, Uploads $attachments, ?Entity $user): array {
        $table = TableRegistry::get('Services.ServiceRequests');
        $token = $user === null ? rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=') : null;

        $values = [
            'service_id' => (int)$service->id,
            'user_id' => $user === null ? null : (int)$user->id,
            'name' => trim((string)$data['name']),
            'email' => $user === null ? Email::normalize((string)$data['email']) : (string)$user->email,
            'phone' => trim((string)($data['phone'] ?? '')) ?: null,
            'answers' => self::answers($fields, $data),
            'witnesses' => self::witnesses($service, $data),
            'token_hash' => $token === null ? null : hash('sha256', $token),
            'confirmed_at' => $user === null ? null : gmdate('Y-m-d H:i:s'),
        ];
        $request = Sequence::retry(fn () => $table->save($values + ['number' => Sequence::next($table, 'number')]));

        $fileTable = TableRegistry::get('Services.ServiceRequestFiles');
        foreach ($attachments->store(ServiceRequestFiles::FILE_CATEGORY) as $file) {
            $fileTable->save(['service_request_id' => (int)$request->id, 'file_id' => (int)$file->id]);
        }

        if ($user !== null) {
            $this->_received($service, $request);
        } else {
            TenantMail::send((string)$request->email, sprintf('Confirme o pedido n.º %d', $request->number), [
                sprintf('Olá %s,', $request->name),
                sprintf('Recebemos o seu pedido de «%s». Para que chegue à junta, confirme-o no link abaixo.', $service->title),
                'O mesmo link serve para acompanhar o pedido: guarde este email. Se não fez este pedido, ignore-o; sem confirmação, não chega à junta.',
            ], ['label' => 'Confirmar o pedido', 'url' => self::followUrl($token)]);
        }

        return ['request' => $request, 'token' => $token];
    }

/**
 * Confirms a request without an account (the button of the follow-up page). A
 * request already confirmed is left as it is.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return bool True if it was confirmed now.
 */
    public function confirm(Entity $request): bool {
        if ($request->confirmed_at !== null) {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        TableRegistry::get('Services.ServiceRequests')->updateAll(
            ['confirmed_at' => $now],
            ['id' => (int)$request->id, 'confirmed_at IS' => null]
        );
        $request->confirmed_at = $now;
        $service = TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first();
        if ($service !== null) {
            $item = $this->_reachJunta($service, $request);
            TenantMail::send((string)$request->email, sprintf('Pedido n.º %d confirmado', $request->number), [
                sprintf('Olá %s,', $request->name),
                sprintf('O seu pedido de «%s» chegou à junta. Vai receber um email quando o estado mudar.', $service->title),
                Inbox::followSentence($item),
            ]);
        }

        return true;
    }

/**
 * Deletes the requests of the current tenant never confirmed and created
 * before $before, with their documents. They never reached the junta.
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Requests deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        $requests = TableRegistry::get('Services.ServiceRequests');
        $expired = $requests->find()->where([
            'ServiceRequests.confirmed_at IS' => null,
            'ServiceRequests.created <' => $before->format('Y-m-d H:i:s'),
        ])->toArray();
        foreach ($expired as $request) {
            $this->delete($request);
        }

        return count($expired);
    }

/**
 * Applies the retention of each service with one (services.retention_months):
 * deletes the requests closed (done or refused) longer ago than that, with
 * their documents. Without a retention, a request is never deleted.
 *
 * @param \DateTimeImmutable|null $now Now (UTC; null: the current time).
 * @return int Requests deleted.
 */
    public function purgeExpired(?DateTimeImmutable $now = null): int {
        $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $requests = TableRegistry::get('Services.ServiceRequests');
        $deleted = 0;
        foreach (TableRegistry::get('Services.Services')->find()->where(['Services.retention_months IS NOT' => null])->toArray() as $service) {
            $limit = $now->modify(sprintf('-%d months', (int)$service->retention_months))->format('Y-m-d H:i:s');
            $requestIds = array_map(fn ($request) => (int)$request->id, $requests->find()->select(['ServiceRequests.id'])->where(['ServiceRequests.service_id' => (int)$service->id])->toArray());
            if ($requestIds === []) {
                continue;
            }
            $closed = TableRegistry::get('Inbox.InboxItems')->find()->where([
                'InboxItems.type' => ServiceRequests::INBOX_TYPE,
                'InboxItems.source_id IN' => $requestIds,
                'InboxItems.status IN' => InboxItems::CLOSED,
                'InboxItems.closed_at <' => $limit,
            ])->toArray();
            foreach ($closed as $item) {
                $request = $requests->find()->where(['ServiceRequests.id' => (int)$item->source_id])->first();
                if ($request !== null) {
                    $this->delete($request);
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

/**
 * Records a check made at the counter: the identity of the fregues or the
 * witnesses (by whom and when).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param string $check 'identity' or 'witnesses'.
 * @param \Nata\ORM\Entity $staff Who checked.
 * @return void
 */
    public function recordCheck(Entity $request, string $check, Entity $staff): void {
        $values = [$check . '_checked_at' => gmdate('Y-m-d H:i:s'), $check . '_checked_by' => (int)$staff->id];
        TableRegistry::get('Services.ServiceRequests')->updateAll($values, ['id' => (int)$request->id]);
        $request->set($values);
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        if ($item !== null) {
            Inbox::record($item, InboxEvents::ACTION, (int)$staff->id, ['body' => $check === 'identity' ? 'Confirmou a identidade do freguês ao balcão' : 'Confirmou as testemunhas ao balcão']);
        }
    }

/**
 * Why a check at the counter cannot be undone, or null: only while the
 * request is open and its document was not issued (the document relies on
 * it).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return string|null Message (pt-PT).
 */
    public function undoRefusal(Entity $request): ?string {
        if (TableRegistry::get('Services.ServiceDocuments')->ofRequest((int)$request->id) !== null) {
            return 'O documento deste pedido já foi emitido: o registo das verificações já não pode ser anulado.';
        }
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        if ($item !== null && !$item->isOpen()) {
            return 'Este pedido já está fechado.';
        }

        return null;
    }

/**
 * Undoes a check made at the counter (registered by mistake), while
 * undoRefusal() allows it; the history keeps both.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param string $check 'identity' or 'witnesses'.
 * @param \Nata\ORM\Entity $staff Who undoes it.
 * @return void
 */
    public function undoCheck(Entity $request, string $check, Entity $staff): void {
        $values = [$check . '_checked_at' => null, $check . '_checked_by' => null];
        TableRegistry::get('Services.ServiceRequests')->updateAll($values, ['id' => (int)$request->id]);
        $request->set($values);
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        if ($item !== null) {
            Inbox::record($item, InboxEvents::ACTION, (int)$staff->id, ['body' => $check === 'identity' ? 'Anulou o registo da identidade do freguês' : 'Anulou o registo das testemunhas']);
        }
    }

/**
 * Why a request cannot get a status yet (the inbox's guard), or null: it is
 * done only after the checks its service asks for and, for a service that
 * issues a document, after issuing it (DocumentIssuer).
 *
 * @param \Nata\ORM\Entity $item Request of the inbox.
 * @param string $status New status.
 * @return string|null Message (pt-PT).
 */
    public static function refusal(Entity $item, string $status): ?string {
        if ($status !== InboxItems::DONE) {
            return null;
        }
        $request = TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => (int)$item->source_id])->first();
        $service = $request === null ? null : TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first();
        if ($service === null) {
            return null;
        }
        if ($service->issuesDocument() && TableRegistry::get('Services.ServiceDocuments')->ofRequest((int)$request->id) === null) {
            return sprintf('Antes de concluir, emita o %s (botão «Emitir %s»).', DocumentIssuer::lowerFirst((string)($service->document_title ?: $service->title)), $service->documentKind());
        }

        return self::missingCheck($request, $service);
    }

/**
 * After the status of a request changed (the inbox's onStatus): when it was
 * concluded and its service was made from a template, tells the modules that
 * follow it (Outcomes 'services.<template>.done', e.g. the register of the
 * dog licences), with plain data: the request, who asked and the answers.
 *
 * @param \Nata\ORM\Entity $item Request of the inbox.
 * @param string $previousStatus Status before.
 * @return int Listeners that ran.
 */
    public static function publishOutcome(Entity $item, string $previousStatus): int {
        if ((string)$item->status !== InboxItems::DONE || $previousStatus === InboxItems::DONE) {
            return 0;
        }
        $request = TableRegistry::get('Services.ServiceRequests')->find()->where(['ServiceRequests.id' => (int)$item->source_id])->first();
        $service = $request === null ? null : TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first();
        if ($service === null || (string)$service->template === '') {
            return 0;
        }
        $purpose = sprintf('services.%s.done', (string)$service->template);
        if (!Outcomes::followed($purpose)) {
            return 0;
        }
        $answers = [];
        foreach ($request->answerList() as $answer) {
            $answers[$answer['key']] = $answer['value'];
        }
        $fees = [];
        foreach ($service->feeRows() as $row) {
            $fees[$row['label']] = $row['amount'];
        }

        return Outcomes::publish($purpose, [
            'source_key' => 'services:' . (int)$request->id,
            'reference' => $request->reference(),
            'service_title' => (string)$service->title,
            'user_id' => $request->user_id === null ? null : (int)$request->user_id,
            'name' => (string)$request->name,
            'email' => (string)$request->email,
            'phone' => (string)$request->phone,
            'answers' => $answers,
            'fees' => $fees,
            'concluded_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * The first check at the counter its service asks for that is still missing,
 * or null.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param \Nata\ORM\Entity $service Its service.
 * @return string|null Message (pt-PT).
 */
    public static function missingCheck(Entity $request, Entity $service): ?string {
        if ($service->checksIdentityInPerson() && $request->identity_checked_at === null) {
            return 'Antes de concluir, registe que confirmou a identidade do freguês ao balcão.';
        }
        if ((int)$service->witnesses > 0 && $request->witnesses_checked_at === null) {
            return 'Antes de concluir, registe que confirmou as testemunhas presencialmente.';
        }

        return null;
    }

/**
 * Deletes a request with its attachments and its issued document (records and
 * files).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return void
 */
    public function delete(Entity $request): void {
        $fileTable = TableRegistry::get('Services.ServiceRequestFiles');
        $files = $fileTable->filesOf((int)$request->id);
        $documents = TableRegistry::get('Services.ServiceDocuments');
        $document = $documents->ofRequest((int)$request->id);
        $documentFiles = $document === null || !$document->file_id ? [] : TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$document->file_id])->toArray();
        $documents->deleteAll(['service_request_id' => (int)$request->id]);
        $fileTable->deleteAll(['service_request_id' => (int)$request->id]);
        TableRegistry::get('Services.ServiceRequests')->deleteAll(['id' => (int)$request->id]);
        Inbox::remove(ServiceRequests::INBOX_TYPE, (int)$request->id);
        foreach ($documentFiles as $file) {
            FileStorage::delete($file);
        }
        foreach ($files as $file) {
            FileStorage::delete($file);
        }
    }

/**
 * Answers to the fields of the service, with the label at the time (empty
 * optional answers are left out).
 *
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @param array $data Data of the form.
 * @return array<int, array{key: string, label: string, value: string}>
 */
    public static function answers(array $fields, array $data): array {
        $answers = [];
        foreach ($fields as $field) {
            $value = self::normalize((string)$field->type, $data[RequestForm::fieldName((string)$field->field_key)] ?? '');
            // A question of another case: its answer (typed before the
            // answer it depends on changed) is not kept.
            if ($value !== '' && $field->appliesTo($data)) {
                $answers[] = ['key' => (string)$field->field_key, 'label' => (string)$field->label, 'value' => $value];
            }
        }

        return $answers;
    }

/**
 * Witnesses of the request (each one key => value), or null for a service
 * without them.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array $data Data of the form.
 * @return array<int, array<string, string>>|null
 */
    public static function witnesses(Entity $service, array $data): ?array {
        $witnesses = [];
        for ($number = 1; $number <= (int)$service->witnesses; $number++) {
            $witness = [];
            foreach ($service->witnessFieldKeys() as $key) {
                $witness[$key] = self::normalize($key === 'tax_number' ? 'tax_number' : 'text', $data[RequestForm::witnessName($number, $key)] ?? '');
            }
            $witnesses[] = $witness;
        }

        return $witnesses === [] ? null : $witnesses;
    }

/**
 * Stored form of an answer: trimmed; a NIF only with its digits; a date as
 * Y-m-d.
 *
 * @param string $type Type of the field.
 * @param mixed $value Value from the form.
 * @return string
 */
    public static function normalize(string $type, mixed $value): string {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        $value = trim((string)$value);
        if ($type === 'tax_number') {
            return (string)preg_replace('/\D/', '', $value);
        }
        if ($type === 'date') {
            return substr($value, 0, 10);
        }

        return $value;
    }

/**
 * Follow-up link of a request without an account.
 *
 * @param string $token Token.
 * @return string URL.
 */
    public static function followUrl(string $token): string {
        return TenantMail::url('/servicos/acompanhar/' . $token);
    }

/**
 * Emails of a request that reached the junta at once (from an account).
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param \Nata\ORM\Entity $request Request.
 * @return void
 */
    private function _received(Entity $service, Entity $request): void {
        $item = $this->_reachJunta($service, $request);
        TenantMail::send((string)$request->email, sprintf('Pedido n.º %d recebido', $request->number), [
            sprintf('Olá %s,', $request->name),
            sprintf('O seu pedido de «%s» chegou à junta. Vai receber um email quando o estado mudar.', $service->title),
            Inbox::followSentence($item),
        ], ['label' => 'Ver o pedido', 'url' => TenantMail::url('/servicos/pedidos/' . $request->id)]);
    }

/**
 * A request reaches the junta: its row in the inbox (deadline from the
 * service; the permission of a service with sensitive data) and an email to
 * the tenant's address, a reply going to the fregues. The email has only the
 * name and the service: the answers stay in the management area.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param \Nata\ORM\Entity $request Request.
 * @return \Nata\ORM\Entity The request in the inbox.
 */
    private function _reachJunta(Entity $service, Entity $request): Entity {
        $item = Inbox::open(ServiceRequests::INBOX_TYPE, (int)$request->id, [
            'reference' => $request->reference(),
            'title' => (string)$service->title,
            'name' => (string)$request->name,
            'email' => (string)$request->email,
            'user_id' => $request->user_id ? (int)$request->user_id : null,
            'follow_path' => $request->user_id ? '/servicos/pedidos/' . $request->id : null,
            'permission' => $service->restricted ? 'services/restricted' : null,
            'response_days' => (int)$service->response_days,
        ]);
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail !== '') {
            TenantMail::send($juntaEmail, sprintf('Novo pedido n.º %d: %s', $request->number, $service->title), [
                sprintf('%s pediu «%s».', $request->name, $service->title),
            ], ['label' => 'Ver na gestão', 'url' => TenantMail::url('/gestao/servicos/pedidos/' . $request->id)], (string)$request->email);
        }

        return $item;
    }

}
