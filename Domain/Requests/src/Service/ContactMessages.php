<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Service;

use App\Core\Auth\Email;
use App\Core\Content\Sequence;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Domain\Requests\Model\Table\ContactRequests;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The life of a message of the contact form: sent, confirmed by the sender
 * through the emailed link, answered by the junta. Each step sends its email.
 */
class ContactMessages {

/**
 * Saves a message and emails the follow-up link to the sender. A message of
 * someone logged in with the same email is confirmed at once.
 *
 * @param array $data Fields of the form (type, subject, message, name, email, phone).
 * @param string|null $accountEmail Email of the logged-in user, or null.
 * @return array{request: \Nata\ORM\Entity, token: string}
 */
    public function send(array $data, ?string $accountEmail): array {
        $table = TableRegistry::get('Requests.ContactRequests');
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $email = Email::normalize((string)$data['email']);
        $confirmed = $accountEmail !== null && Email::normalize($accountEmail) === $email;

        $values = [
            'type' => (string)$data['type'],
            'subject' => trim((string)$data['subject']),
            'message' => trim((string)$data['message']),
            'name' => trim((string)$data['name']),
            'email' => $email,
            'phone' => trim((string)($data['phone'] ?? '')) ?: null,
            'status' => $confirmed ? ContactRequests::OPEN : ContactRequests::UNCONFIRMED,
            'confirmed_at' => $confirmed ? gmdate('Y-m-d H:i:s') : null,
            'token_hash' => hash('sha256', $token),
        ];
        $request = Sequence::retry(fn () => $table->save($values + ['number' => Sequence::next($table, 'number')]));

        if ($confirmed) {
            TenantMail::send($email, sprintf('Pedido n.º %d recebido', $request->number), [
                sprintf('Olá %s,', $request->name),
                sprintf('A sua mensagem («%s») chegou à junta. Vai receber a resposta por email.', $request->subject),
            ], ['label' => 'Acompanhar o pedido', 'url' => self::followUrl($token)]);
            $this->_mailJunta($request);
        } else {
            TenantMail::send($email, sprintf('Confirme o pedido n.º %d', $request->number), [
                sprintf('Olá %s,', $request->name),
                sprintf('Recebemos a sua mensagem («%s»). Para que chegue à junta, confirme-a no link abaixo.', $request->subject),
                'O mesmo link serve para ver a resposta: guarde este email. Se não enviou esta mensagem, ignore este email; sem confirmação, não chega à junta.',
            ], ['label' => 'Confirmar o pedido', 'url' => self::followUrl($token)]);
        }

        return ['request' => $request, 'token' => $token];
    }

/**
 * Confirms a message (the sender clicked the button of the follow-up page).
 *
 * @param \Nata\ORM\Entity $request Message.
 * @return bool True if it was confirmed now.
 */
    public function confirm(Entity $request): bool {
        if ($request->status !== ContactRequests::UNCONFIRMED) {
            return false;
        }
        TableRegistry::get('Requests.ContactRequests')->updateAll(
            ['status' => ContactRequests::OPEN, 'confirmed_at' => gmdate('Y-m-d H:i:s')],
            ['id' => (int)$request->id, 'status' => ContactRequests::UNCONFIRMED]
        );
        $request->status = ContactRequests::OPEN;
        $this->_mailJunta($request);

        return true;
    }

/**
 * Saves the junta's follow-up; a new or changed answer is emailed to the sender.
 *
 * @param \Nata\ORM\Entity $request Message (confirmed).
 * @param string $status New status (one of ContactRequests::MANAGED_STATUSES).
 * @param string $response Answer to the sender.
 * @param string $internalNotes Notes for the staff.
 * @return void
 */
    public function update(Entity $request, string $status, string $response, string $internalNotes): void {
        $response = trim($response);
        $previousResponse = trim((string)$request->response);
        if ($response !== '' && $status === ContactRequests::OPEN) {
            $status = ContactRequests::ANSWERED;
        }
        TableRegistry::get('Requests.ContactRequests')->save([
            'id' => (int)$request->id,
            'status' => $status,
            'response' => $response === '' ? null : $response,
            'internal_notes' => trim($internalNotes) === '' ? null : trim($internalNotes),
            'answered_at' => $response !== '' ? ($response === $previousResponse && $request->answered_at ? $request->answered_at : gmdate('Y-m-d H:i:s')) : null,
        ]);

        if ($response === '' || $response === $previousResponse) {
            return;
        }
        TenantMail::send((string)$request->email, sprintf('Resposta ao pedido n.º %d', $request->number), [
            sprintf('Olá %s,', $request->name),
            sprintf('A junta respondeu à sua mensagem «%s»:', $request->subject),
            $response,
        ]);
    }

/**
 * Deletes the messages of the current tenant never confirmed and created
 * before $before (retention: they never reached the junta).
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Messages deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        return (int)TableRegistry::get('Requests.ContactRequests')->deleteAll([
            'status' => ContactRequests::UNCONFIRMED,
            'created <' => $before->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * Follow-up link of a message.
 *
 * @param string $token Token.
 * @return string URL.
 */
    public static function followUrl(string $token): string {
        return TenantMail::url('/contacto/acompanhar/' . $token);
    }

/**
 * Email to the junta (the tenant's address) about a confirmed message; a
 * reply goes to the sender.
 *
 * @param \Nata\ORM\Entity $request Message.
 * @return void
 */
    private function _mailJunta(Entity $request): void {
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail === '') {
            return;
        }
        TenantMail::send($juntaEmail, sprintf('%s n.º %d: %s', $request->typeLabel(), $request->number, $request->subject), [
            sprintf('%s (%s) escreveu:', $request->name, $request->email),
            (string)$request->message,
        ], ['label' => 'Responder na gestão', 'url' => TenantMail::url('/gestao/pedidos/' . $request->id)], (string)$request->email);
    }

}
