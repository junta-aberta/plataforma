<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Service;

use App\Core\Auth\Email;
use App\Core\Calendar\BusinessDays;
use App\Core\Content\Sequence;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Domain\Allotments\Model\Table\AllotmentApplications;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The application of a resident to a community garden: sent without an
 * account, confirmed through the emailed link, then in the garden's waiting
 * list (by order of confirmation) and followed up in the inbox. Given a plot,
 * it is the assignment until the plot is released.
 */
class GardenApplications {

/**
 * Saves an application and emails the confirmation link. One of someone
 * logged in with the same email is confirmed at once.
 *
 * @param \Nata\ORM\Entity $garden Garden.
 * @param array $data Fields of the form (name, email, phone, address, motivation).
 * @param string|null $accountEmail Email of the logged-in user, or null.
 * @return array{application: \Nata\ORM\Entity, token: string, confirmed: bool}
 */
    public function submit(Entity $garden, array $data, ?string $accountEmail): array {
        $table = TableRegistry::get('Allotments.AllotmentApplications');
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $email = Email::normalize((string)$data['email']);
        $confirmed = $accountEmail !== null && Email::normalize($accountEmail) === $email;

        $values = [
            'garden_id' => (int)$garden->id,
            'name' => trim((string)$data['name']),
            'email' => $email,
            'phone' => trim((string)($data['phone'] ?? '')) ?: null,
            'address' => trim((string)$data['address']),
            'motivation' => trim((string)($data['motivation'] ?? '')) ?: null,
            'token_hash' => hash('sha256', $token),
            'confirmed_at' => $confirmed ? gmdate('Y-m-d H:i:s') : null,
        ];
        $application = Sequence::retry(fn () => $table->save($values + ['number' => Sequence::next($table, 'number')]));

        if ($confirmed) {
            $this->_reachJunta($garden, $application, $token);
        } else {
            TenantMail::send($email, sprintf('Confirme a candidatura n.º %d', $application->number), [
                sprintf('Olá %s,', $application->name),
                sprintf('Recebemos a sua candidatura a um talhão em «%s». Para entrar na lista de espera, confirme-a no link abaixo.', $garden->name),
                'O mesmo link mostra o seu lugar na lista: guarde este email. Se não fez este pedido, ignore-o; sem confirmação, não chega à junta.',
            ], ['label' => 'Confirmar a candidatura', 'url' => self::followUrl($token)]);
        }

        return ['application' => $application, 'token' => $token, 'confirmed' => $confirmed];
    }

/**
 * Confirms an application (the button of the follow-up page): it enters the
 * waiting list.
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
        TableRegistry::get('Allotments.AllotmentApplications')->updateAll(['confirmed_at' => $now], ['id' => (int)$application->id, 'confirmed_at IS' => null]);
        $application->confirmed_at = $now;
        $garden = TableRegistry::get('Allotments.AllotmentGardens')->find()->where(['AllotmentGardens.id' => (int)$application->garden_id])->first();
        if ($garden !== null) {
            $this->_reachJunta($garden, $application, $token);
        }

        return true;
    }

/**
 * The waiting list of a garden: the confirmed applications never given a
 * plot whose request is still open in the inbox, by order of confirmation.
 *
 * @param int $gardenId Garden.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function waitingList(int $gardenId): array {
        $applications = TableRegistry::get('Allotments.AllotmentApplications')->find('confirmed', ['garden_id' => $gardenId])
            ->andWhere(['AllotmentApplications.plot_id IS' => null])
            ->toArray();
        $waiting = [];
        foreach ($applications as $application) {
            $item = Inbox::forSource(AllotmentApplications::INBOX_TYPE, (int)$application->id);
            if ($item !== null && in_array($item->status, [InboxItems::DONE, InboxItems::REJECTED], true)) {
                continue;
            }
            $waiting[] = $application;
        }

        return $waiting;
    }

/**
 * Place of an application in its garden's waiting list (1 is the next), or
 * null when it is not waiting.
 *
 * @param \Nata\ORM\Entity $application Application.
 * @return int|null
 */
    public function position(Entity $application): ?int {
        foreach ($this->waitingList((int)$application->garden_id) as $index => $waiting) {
            if ((int)$waiting->id === (int)$application->id) {
                return $index + 1;
            }
        }

        return null;
    }

/**
 * Gives a free plot of its garden to an application: the inbox's row is done,
 * which tells the resident, with the plot.
 *
 * @param \Nata\ORM\Entity $application Application (confirmed, without a plot).
 * @param \Nata\ORM\Entity $plot Free plot of the same garden.
 * @param int|null $userId Who assigns it (the history of the request).
 * @return void
 */
    public function assignPlot(Entity $application, Entity $plot, ?int $userId = null): void {
        $today = BusinessDays::today();
        TableRegistry::get('Allotments.AllotmentApplications')->updateAll(['plot_id' => (int)$plot->id, 'assigned_on' => $today, 'released_on' => null], ['id' => (int)$application->id]);
        $application->set(['plot_id' => (int)$plot->id, 'assigned_on' => $today, 'released_on' => null]);
        $item = Inbox::forSource(AllotmentApplications::INBOX_TYPE, (int)$application->id);
        if ($item !== null) {
            Inbox::record($item, InboxEvents::ACTION, $userId, ['body' => sprintf('Atribuiu o talhão %s', $plot->code)]);
            Inbox::setStatus($item, InboxItems::DONE, [
                sprintf('Foi-lhe atribuído o talhão %s. A junta vai contactá-lo para combinar a entrega da chave e explicar as regras.', $plot->code),
            ], $userId);
        }
    }

/**
 * Releases the plot of an assignment (the resident gave it up or lost it):
 * the plot becomes free and the history stays.
 *
 * @param \Nata\ORM\Entity $application Assignment.
 * @param int|null $userId Who releases it (the history of the request).
 * @return void
 */
    public function release(Entity $application, ?int $userId = null): void {
        $today = BusinessDays::today();
        TableRegistry::get('Allotments.AllotmentApplications')->updateAll(['released_on' => $today], ['id' => (int)$application->id]);
        $application->released_on = $today;
        $item = Inbox::forSource(AllotmentApplications::INBOX_TYPE, (int)$application->id);
        if ($item !== null) {
            Inbox::record($item, InboxEvents::ACTION, $userId, ['body' => 'Libertou o talhão']);
        }
    }

/**
 * Emails a notice to the current holders of the plots of a garden.
 *
 * @param \Nata\ORM\Entity $garden Garden.
 * @param string $subject Subject.
 * @param string $message Message (paragraphs separated by a blank line).
 * @return int People emailed.
 */
    public function noticeToHolders(Entity $garden, string $subject, string $message): int {
        $holders = TableRegistry::get('Allotments.AllotmentApplications')->find('holding', ['garden_id' => (int)$garden->id])->toArray();
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim($message)) ?: [])));
        $sent = [];
        foreach ($holders as $holder) {
            if (isset($sent[$holder->email])) {
                continue;
            }
            TenantMail::send((string)$holder->email, $subject, array_merge([sprintf('Olá %s,', $holder->name)], $paragraphs, [sprintf('— Junta de freguesia, sobre «%s».', $garden->name)]));
            $sent[$holder->email] = true;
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
        return (int)TableRegistry::get('Allotments.AllotmentApplications')->deleteAll([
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
        return TenantMail::url('/hortas/acompanhar/' . $token);
    }

/**
 * A confirmed application reaches the junta: its row in the inbox, an email
 * to the resident with the follow-up link and one to the junta.
 *
 * @param \Nata\ORM\Entity $garden Garden.
 * @param \Nata\ORM\Entity $application Application.
 * @param string $token Token of the follow-up link.
 * @return void
 */
    private function _reachJunta(Entity $garden, Entity $application, string $token): void {
        Inbox::open(AllotmentApplications::INBOX_TYPE, (int)$application->id, [
            'reference' => $application->reference(),
            'title' => 'Talhão em ' . $garden->name,
            'name' => (string)$application->name,
            'email' => (string)$application->email,
            'response_days' => (int)Configure::read('Allotments.responseDays'),
        ]);
        TenantMail::send((string)$application->email, sprintf('Candidatura n.º %d na lista de espera', $application->number), [
            sprintf('Olá %s,', $application->name),
            sprintf('A sua candidatura a um talhão em «%s» chegou à junta e está na lista de espera. Vai receber um email quando lhe for atribuído um talhão.', $garden->name),
        ], ['label' => 'Ver o lugar na lista', 'url' => self::followUrl($token)]);
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail !== '') {
            TenantMail::send($juntaEmail, sprintf('Nova candidatura às hortas n.º %d: %s', $application->number, $garden->name), [
                sprintf('%s candidatou-se a um talhão em «%s».', $application->name, $garden->name),
            ], ['label' => 'Ver na gestão', 'url' => TenantMail::url('/gestao/hortas/candidaturas/' . $application->id)], (string)$application->email);
        }
    }

}
