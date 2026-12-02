<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Service;

use App\Core\Auth\Email;
use App\Core\Content\Sequence;
use App\Core\Inbox\Inbox;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Domain\Requests\Model\Table\ContactRequests;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The life of a message of the contact form: sent, confirmed by the sender
 * through the emailed link, then followed up by the junta in the inbox (which
 * emails the answer and the changes of status).
 */
class ContactMessages {

/**
 * Saves a message and emails the follow-up link to the sender. A message of
 * someone logged in with the same email is confirmed at once.
 *
 * @param array $data Fields of the form (type, subject, message, name, email, phone).
 * @param string|null $accountEmail Email of the logged-in user, or null.
 * @return array{request: \Nata\ORM\Entity, token: string, confirmed: bool}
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
            'confirmed_at' => $confirmed ? gmdate('Y-m-d H:i:s') : null,
            'token_hash' => hash('sha256', $token),
        ];
        $request = Sequence::retry(fn () => $table->save($values + ['number' => Sequence::next($table, 'number')]));

        if ($confirmed) {
            $this->_reachJunta($request);
            TenantMail::send($email, sprintf('Pedido n.º %d recebido', $request->number), [
                sprintf('Olá %s,', $request->name),
                sprintf('A sua mensagem («%s») chegou à junta. Vai receber a resposta por email.', $request->subject),
            ], ['label' => 'Acompanhar o pedido', 'url' => self::followUrl($token)]);
        } else {
            TenantMail::send($email, sprintf('Confirme o pedido n.º %d', $request->number), [
                sprintf('Olá %s,', $request->name),
                sprintf('Recebemos a sua mensagem («%s»). Para que chegue à junta, confirme-a no link abaixo.', $request->subject),
                'O mesmo link serve para ver a resposta: guarde este email. Se não enviou esta mensagem, ignore este email; sem confirmação, não chega à junta.',
            ], ['label' => 'Confirmar o pedido', 'url' => self::followUrl($token)]);
        }

        return ['request' => $request, 'token' => $token, 'confirmed' => $confirmed];
    }

/**
 * Confirms a message (the sender clicked the button of the follow-up page).
 *
 * @param \Nata\ORM\Entity $request Message.
 * @return bool True if it was confirmed now.
 */
    public function confirm(Entity $request): bool {
        if ($request->confirmed_at !== null) {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        TableRegistry::get('Requests.ContactRequests')->updateAll(
            ['confirmed_at' => $now],
            ['id' => (int)$request->id, 'confirmed_at IS' => null]
        );
        $request->confirmed_at = $now;
        $this->_reachJunta($request);

        return true;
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
            'confirmed_at IS' => null,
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
 * A confirmed message reaches the junta: its request in the inbox and an
 * email to the tenant's address (a reply goes to the sender).
 *
 * @param \Nata\ORM\Entity $request Message.
 * @return void
 */
    private function _reachJunta(Entity $request): void {
        Inbox::open(ContactRequests::INBOX_TYPE, (int)$request->id, [
            'reference' => sprintf('Pedido n.º %d', $request->number),
            'title' => $request->typeLabel() . ': ' . $request->subject,
            'name' => (string)$request->name,
            'email' => (string)$request->email,
            'response_days' => (int)Configure::read('Requests.responseDays'),
        ]);
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail === '') {
            return;
        }
        TenantMail::send($juntaEmail, sprintf('%s n.º %d: %s', $request->typeLabel(), $request->number, $request->subject), [
            sprintf('%s (%s) escreveu:', $request->name, $request->email),
            (string)$request->message,
        ], ['label' => 'Responder na gestão', 'url' => TenantMail::url('/gestao/contacto/' . $request->id)], (string)$request->email);
    }

}
