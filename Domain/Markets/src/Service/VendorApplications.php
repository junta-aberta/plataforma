<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Service;

use App\Core\Auth\Email;
use App\Core\Content\Sequence;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Domain\Markets\Model\Table\MarketApplications;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The application of a vendor to a market: sent without an account, confirmed
 * through the emailed link (like the contact form), followed up by the junta in
 * the inbox; an accepted one gets a stall. The junta can send a notice to the
 * accepted vendors of a market.
 */
class VendorApplications {

/**
 * Saves an application and emails the confirmation link. One of someone
 * logged in with the same email is confirmed at once.
 *
 * @param \Nata\ORM\Entity $market Market.
 * @param array $data Fields of the form (name, business_name, email, phone, tax_number, product, description).
 * @param string|null $accountEmail Email of the logged-in user, or null.
 * @return array{application: \Nata\ORM\Entity, token: string, confirmed: bool}
 */
    public function submit(Entity $market, array $data, ?string $accountEmail): array {
        $table = TableRegistry::get('Markets.MarketApplications');
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $email = Email::normalize((string)$data['email']);
        $confirmed = $accountEmail !== null && Email::normalize($accountEmail) === $email;

        $values = [
            'market_id' => (int)$market->id,
            'name' => trim((string)$data['name']),
            'business_name' => trim((string)($data['business_name'] ?? '')) ?: null,
            'email' => $email,
            'phone' => trim((string)($data['phone'] ?? '')) ?: null,
            'tax_number' => preg_replace('/\D/', '', (string)($data['tax_number'] ?? '')) ?: null,
            'product' => (string)$data['product'],
            'description' => trim((string)$data['description']),
            'token_hash' => hash('sha256', $token),
            'confirmed_at' => $confirmed ? gmdate('Y-m-d H:i:s') : null,
        ];
        $application = Sequence::retry(fn () => $table->save($values + ['number' => Sequence::next($table, 'number')]));

        if ($confirmed) {
            $this->_reachJunta($market, $application, $token);
        } else {
            TenantMail::send($email, sprintf('Confirme a candidatura n.º %d', $application->number), [
                sprintf('Olá %s,', $application->name),
                sprintf('Recebemos a sua candidatura a «%s». Para que chegue à junta, confirme-a no link abaixo.', $market->name),
                'O mesmo link serve para acompanhar a candidatura: guarde este email. Se não fez este pedido, ignore-o; sem confirmação, não chega à junta.',
            ], ['label' => 'Confirmar a candidatura', 'url' => self::followUrl($token)]);
        }

        return ['application' => $application, 'token' => $token, 'confirmed' => $confirmed];
    }

/**
 * Confirms an application (the button of the follow-up page).
 *
 * @param \Nata\ORM\Entity $application Application.
 * @param string $token Token of the link (for the email that follows).
 * @return bool True if it was confirmed now.
 */
    public function confirm(Entity $application, string $token): bool {
        if ($application->confirmed_at !== null) {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        TableRegistry::get('Markets.MarketApplications')->updateAll(['confirmed_at' => $now], ['id' => (int)$application->id, 'confirmed_at IS' => null]);
        $application->confirmed_at = $now;
        $market = TableRegistry::get('Markets.Markets')->find()->where(['Markets.id' => (int)$application->market_id])->first();
        if ($market !== null) {
            $this->_reachJunta($market, $application, $token);
        }

        return true;
    }

/**
 * Gives an application a stall (or none) and accepts it: the inbox's row is
 * done, which tells the vendor, with the stall.
 *
 * @param \Nata\ORM\Entity $application Application (confirmed).
 * @param int|null $stallId Stall of its market, or null.
 * @param int|null $userId Who assigns it (the history of the request).
 * @return void
 */
    public function assignStall(Entity $application, ?int $stallId, ?int $userId = null): void {
        $previousStallId = $application->stall_id === null ? null : (int)$application->stall_id;
        TableRegistry::get('Markets.MarketApplications')->updateAll(['stall_id' => $stallId], ['id' => (int)$application->id]);
        $application->stall_id = $stallId;
        $item = Inbox::forSource(MarketApplications::INBOX_TYPE, (int)$application->id);
        if ($item === null) {
            return;
        }
        if ($stallId === null) {
            if ($previousStallId !== null) {
                Inbox::record($item, InboxEvents::ACTION, $userId, ['body' => 'Retirou a banca']);
            }

            return;
        }
        $stall = TableRegistry::get('Markets.MarketStalls')->find()->where(['MarketStalls.id' => $stallId])->first();
        if ($stallId !== $previousStallId) {
            Inbox::record($item, InboxEvents::ACTION, $userId, ['body' => sprintf('Atribuiu a banca %s', $stall === null ? '' : $stall->code)]);
        }
        Inbox::setStatus($item, InboxItems::DONE, [
            sprintf('A sua candidatura foi aceite. Ficou com a banca %s.', $stall === null ? '' : $stall->code),
        ], $userId);
    }

/**
 * Emails a notice to the accepted vendors of a market (those with a stall).
 *
 * @param \Nata\ORM\Entity $market Market.
 * @param string $subject Subject.
 * @param string $message Message (paragraphs separated by a blank line).
 * @return int Vendors emailed.
 */
    public function noticeToVendors(Entity $market, string $subject, string $message): int {
        $applications = TableRegistry::get('Markets.MarketApplications')->find('confirmed', ['market_id' => (int)$market->id])
            ->andWhere(['MarketApplications.stall_id IS NOT' => null])
            ->toArray();
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($message)) ?: [])));
        $sent = [];
        foreach ($applications as $application) {
            if (isset($sent[$application->email])) {
                continue;
            }
            TenantMail::send((string)$application->email, $subject, array_merge([sprintf('Olá %s,', $application->name)], $paragraphs, [sprintf('— Junta de freguesia, sobre «%s».', $market->name)]));
            $sent[$application->email] = true;
        }

        return count($sent);
    }

/**
 * Deletes the applications never confirmed and created before $before.
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Applications deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        return (int)TableRegistry::get('Markets.MarketApplications')->deleteAll([
            'confirmed_at IS' => null,
            'created <' => $before->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * Follow-up link of an application.
 *
 * @param string $token Token.
 * @return string URL.
 */
    public static function followUrl(string $token): string {
        return TenantMail::url('/feiras/acompanhar/' . $token);
    }

/**
 * A confirmed application reaches the junta: its row in the inbox, an email
 * to the vendor with the follow-up link and one to the junta.
 *
 * @param \Nata\ORM\Entity $market Market.
 * @param \Nata\ORM\Entity $application Application.
 * @param string $token Token of the follow-up link.
 * @return void
 */
    private function _reachJunta(Entity $market, Entity $application, string $token): void {
        Inbox::open(MarketApplications::INBOX_TYPE, (int)$application->id, [
            'reference' => $application->reference(),
            'title' => (string)$market->name . ': ' . $application->productLabel(),
            'name' => (string)$application->name,
            'email' => (string)$application->email,
            'response_days' => (int)Configure::read('Markets.responseDays'),
        ]);
        TenantMail::send((string)$application->email, sprintf('Candidatura n.º %d recebida', $application->number), [
            sprintf('Olá %s,', $application->name),
            sprintf('A sua candidatura a «%s» chegou à junta. Vai receber um email quando for decidida.', $market->name),
        ], ['label' => 'Acompanhar a candidatura', 'url' => self::followUrl($token)]);
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail !== '') {
            TenantMail::send($juntaEmail, sprintf('Nova candidatura n.º %d: %s', $application->number, $market->name), [
                sprintf('%s candidatou-se a «%s» (%s).', $application->name, $market->name, $application->productLabel()),
            ], ['label' => 'Ver na gestão', 'url' => TenantMail::url('/gestao/feiras/candidaturas/' . $application->id)], (string)$application->email);
        }
    }

}
