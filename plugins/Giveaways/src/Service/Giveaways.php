<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Giveaways\Service;

use App\Core\Calendar\BusinessDays;
use App\Core\Files\Photos;
use App\Core\Files\Uploads;
use App\Core\Mail\TenantMail;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * "Dar e receber na freguesia": a resident with an account offers an object
 * (with an optional photo), whoever wants it writes through the site (the
 * email goes to the giver, with a reply-to), the giver marks it reserved or
 * given, and an offer leaves the site after Giveaways.days.
 */
class Giveaways {

/**
 * Saves a new offer of an account, with the photo.
 *
 * @param int $userId Giver.
 * @param array $data Fields of the form (title, category, description, place).
 * @param \App\Core\Files\Uploads $photo The photo (0 or 1 files).
 * @return \Nata\ORM\Entity
 */
    public function offer(int $userId, array $data, Uploads $photo): Entity {
        $values = [
            'user_id' => $userId,
            'title' => trim((string)$data['title']),
            'category' => (string)$data['category'],
            'description' => trim((string)$data['description']),
            'place' => trim((string)($data['place'] ?? '')) ?: null,
            'status' => 'available',
            'expires_on' => self::expiry(),
        ];
        $item = TableRegistry::get('Giveaways.GiveawayItems')->save($values);
        // The photo of a new offer (App\Core\Files\Photos): with JavaScript or without, there is no other.
        Photos::save($item, $photo, 'photo', 'giveaways', []);

        return $item;
    }

/**
 * Emails the giver the message of someone who wants the object; replies go
 * to that person.
 *
 * @param \Nata\ORM\Entity $item Offer.
 * @param \Nata\ORM\Entity $sender Account of the person who wants it.
 * @param string $message Message.
 * @return bool Whether the email was sent.
 */
    public function contact(Entity $item, Entity $sender, string $message): bool {
        $giver = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => (int)$item->user_id])->first();
        if ($giver === null || !$giver->active) {
            return false;
        }
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($message)) ?: [])));

        return TenantMail::send((string)$giver->email, sprintf('Dar e receber: «%s»', $item->title), array_merge([
            sprintf('Olá %s,', $giver->name),
            sprintf('%s (%s) escreveu-lhe sobre «%s»:', $sender->name, $sender->email, $item->title),
        ], $paragraphs, [
            'Para responder, responda a este email. Quando o objeto estiver prometido ou entregue, marque-o no site para não receber mais mensagens.',
        ]), ['label' => 'Os meus anúncios', 'url' => TenantMail::url('/dar-e-receber/os-meus')], (string)$sender->email);
    }

/**
 * Deletes an offer with its photo.
 *
 * @param \Nata\ORM\Entity $item Offer.
 * @return void
 */
    public function delete(Entity $item): void {
        Photos::deleteAll($item);
        TableRegistry::get('Giveaways.GiveawayItems')->delete($item);
    }

/**
 * Deletes the offers that left the site (expired or given) more than
 * Giveaways.keepDays ago, with their photos.
 *
 * @return int Offers deleted.
 */
    public function purgeOld(): int {
        $limit = (new DateTimeImmutable(BusinessDays::today(), new DateTimeZone('UTC')))->modify(sprintf('-%d days', (int)Configure::read('Giveaways.keepDays')));
        $table = TableRegistry::get('Giveaways.GiveawayItems');
        $old = $table->find()->where(['OR' => [
            ['GiveawayItems.expires_on <' => $limit->format('Y-m-d')],
            ['GiveawayItems.status' => 'given', 'GiveawayItems.updated <' => $limit->format('Y-m-d 00:00:00')],
        ]])->toArray();
        foreach ($old as $item) {
            $this->delete($item);
        }

        return count($old);
    }

/**
 * Last day on the site of an offer published (or renewed) today.
 *
 * @return string Y-m-d.
 */
    public static function expiry(): string {
        return (new DateTimeImmutable(BusinessDays::today(), new DateTimeZone('UTC')))->modify(sprintf('+%d days', (int)Configure::read('Giveaways.days')))->format('Y-m-d');
    }

}
