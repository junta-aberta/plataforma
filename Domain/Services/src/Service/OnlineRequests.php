<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Service;

use App\Core\Auth\Email;
use App\Core\Content\Sequence;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Domain\Services\Form\ServiceRequest\Main as RequestForm;
use Domain\Services\Model\Table\ServiceRequestFiles;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The online request of a service: saved with its answers, witnesses and
 * documents; from an account it reaches the junta at once, without one only
 * when the email is confirmed through the emailed link (like the contact form).
 * Each step sends its email.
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
        $this->_mailJunta($service, $request);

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
 * Deletes a request with its documents (records and files).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return void
 */
    public function delete(Entity $request): void {
        $fileTable = TableRegistry::get('Services.ServiceRequestFiles');
        $files = $fileTable->filesOf((int)$request->id);
        $fileTable->deleteAll(['service_request_id' => (int)$request->id]);
        TableRegistry::get('Services.ServiceRequests')->deleteAll(['id' => (int)$request->id]);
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
            if ($value !== '') {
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
        TenantMail::send((string)$request->email, sprintf('Pedido n.º %d recebido', $request->number), [
            sprintf('Olá %s,', $request->name),
            sprintf('O seu pedido de «%s» chegou à junta. Vai receber um email quando o estado mudar.', $service->title),
        ], ['label' => 'Ver os meus pedidos', 'url' => TenantMail::url('/servicos/pedidos/' . $request->id)]);
        $this->_mailJunta($service, $request);
    }

/**
 * Email to the junta (the tenant's address) about a request that reached it;
 * a reply goes to the fregues. Only the name and the service: the answers
 * stay in the management area.
 *
 * @param \Nata\ORM\Entity|null $service Service.
 * @param \Nata\ORM\Entity $request Request.
 * @return void
 */
    private function _mailJunta(?Entity $service, Entity $request): void {
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail === '' || $service === null) {
            return;
        }
        TenantMail::send($juntaEmail, sprintf('Novo pedido n.º %d: %s', $request->number, $service->title), [
            sprintf('%s pediu «%s».', $request->name, $service->title),
        ], ['label' => 'Ver na gestão', 'url' => TenantMail::url('/gestao/servicos/pedidos/' . $request->id)], (string)$request->email);
    }

}
