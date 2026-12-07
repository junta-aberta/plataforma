<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Outages\Service;

use App\Core\Auth\Email;
use App\Core\Mail\TenantMail;
use App\View\Helper\Content;
use DateTimeInterface;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The email notices of the outages: a resident subscribes an email (confirmed
 * through the emailed link, which also unsubscribes), and the junta emails a
 * published outage to the confirmed subscriptions, once.
 */
class OutageNotices {

/**
 * Subscribes an email and sends the confirmation link. An email already
 * subscribed gets a new link (the old one stops working); the answer to the
 * visitor is always the same.
 *
 * @param string $email Email.
 * @return void
 */
    public function subscribe(string $email): void {
        $table = TableRegistry::get('Outages.OutageSubscriptions');
        $email = Email::normalize($email);
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $subscription = $table->find()->where(['OutageSubscriptions.email' => $email])->first();
        if ($subscription === null) {
            $table->save(['email' => $email, 'token_hash' => hash('sha256', $token), 'confirmed_at' => null]);
        } else {
            $table->updateAll(['token_hash' => hash('sha256', $token)], ['id' => (int)$subscription->id]);
        }
        $confirmed = $subscription !== null && $subscription->confirmed_at !== null;
        TenantMail::send($email, $confirmed ? 'Já recebe os avisos de cortes' : 'Confirme os avisos de cortes', [
            $confirmed
                ? 'Este email já recebe os avisos de cortes de luz, de água e outros na freguesia. Se quiser deixar de os receber, use o link abaixo.'
                : 'Pediu para receber por email os avisos de cortes de luz, de água e outros na freguesia. Para começar a recebê-los, confirme no link abaixo.',
            'Se não fez este pedido, ignore este email.',
        ], ['label' => $confirmed ? 'Gerir a inscrição' : 'Confirmar', 'url' => self::subscriptionUrl($token)]);
    }

/**
 * Confirms a subscription.
 *
 * @param \Nata\ORM\Entity $subscription Subscription.
 * @return void
 */
    public function confirm(Entity $subscription): void {
        if ($subscription->confirmed_at === null) {
            TableRegistry::get('Outages.OutageSubscriptions')->updateAll(['confirmed_at' => gmdate('Y-m-d H:i:s')], ['id' => (int)$subscription->id]);
        }
    }

/**
 * Deletes a subscription.
 *
 * @param \Nata\ORM\Entity $subscription Subscription.
 * @return void
 */
    public function unsubscribe(Entity $subscription): void {
        TableRegistry::get('Outages.OutageSubscriptions')->delete($subscription);
    }

/**
 * Emails a published outage to every confirmed subscription, each with its
 * own link to unsubscribe (a new token per email), and marks it notified.
 *
 * @param \Nata\ORM\Entity $outage Outage (published, not notified yet).
 * @return int Emails sent.
 */
    public function notify(Entity $outage): int {
        if ($outage->notified_at !== null || !$outage->published) {
            return 0;
        }
        $table = TableRegistry::get('Outages.OutageSubscriptions');
        $when = Content::formatPeriod($outage->starts_at, $outage->ends_at);
        $paragraphs = [
            sprintf('%s: %s.', $outage->kindLabel(), $when),
            'Zonas afetadas: ' . trim((string)$outage->area),
        ];
        if ($outage->operator) {
            $paragraphs[] = 'Entidade: ' . $outage->operator . '.';
        }
        if ($outage->notes) {
            $paragraphs = array_merge($paragraphs, array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', (string)$outage->notes) ?: []))));
        }
        if ($outage->source === EredesImport::SOURCE) {
            $paragraphs[] = sprintf('A E-REDES indica os cortes por código postal e as datas podem mudar. Confirme o seu código postal em %s. Fonte: %s.', EredesImport::INFO_URL, EredesImport::ATTRIBUTION);
        }
        $sent = 0;
        foreach ($table->find()->where(['OutageSubscriptions.confirmed_at IS NOT' => null])->toArray() as $subscription) {
            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $table->updateAll(['token_hash' => hash('sha256', $token)], ['id' => (int)$subscription->id]);
            TenantMail::send((string)$subscription->email, sprintf('%s: %s', $outage->kindLabel(), $when), array_merge($paragraphs, [
                sprintf('Recebe este email porque se inscreveu nos avisos de cortes. Para deixar de os receber: %s', self::subscriptionUrl($token)),
            ]), ['label' => 'Ver os cortes previstos', 'url' => TenantMail::url('/cortes')]);
            $sent++;
        }
        TableRegistry::get('Outages.Outages')->updateAll(['notified_at' => gmdate('Y-m-d H:i:s')], ['id' => (int)$outage->id]);

        return $sent;
    }

/**
 * Deletes the subscriptions never confirmed and created before $before.
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Subscriptions deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        return (int)TableRegistry::get('Outages.OutageSubscriptions')->deleteAll([
            'confirmed_at IS' => null,
            'created <' => $before->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * Link to confirm or cancel a subscription.
 *
 * @param string $token Token.
 * @return string URL.
 */
    public static function subscriptionUrl(string $token): string {
        return TenantMail::url('/cortes/inscricao/' . $token);
    }

}
