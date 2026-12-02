<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Service;

use App\Core\Auth\Email;
use App\Core\Content\Sequence;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Domain\Issues\Model\Table\IssuePhotos;
use Domain\Issues\Model\Table\Issues;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * The life of an issue: reported (with photos), confirmed by the reporter
 * through the emailed link, then followed by the junta. Each step sends its
 * email.
 */
class IssueReports {

/**
 * Creates an issue and emails the follow-up link to the reporter. An issue of
 * someone logged in with the same email is confirmed at once (that email is
 * already proven).
 *
 * @param array $data Fields of the form (category, description, address, landmark, latitude, longitude, location_accuracy, reporter_name, reporter_email).
 * @param \App\Core\Files\Uploads $photos Accepted photos.
 * @param string|null $accountEmail Email of the logged-in user, or null.
 * @return array{issue: \Nata\ORM\Entity, token: string} The issue and the token of its link.
 */
    public function report(array $data, Uploads $photos, ?string $accountEmail): array {
        $issues = TableRegistry::get('Issues.Issues');
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $email = Email::normalize((string)$data['reporter_email']);
        $confirmed = $accountEmail !== null && Email::normalize($accountEmail) === $email;
        $now = gmdate('Y-m-d H:i:s');

        $values = [
            'category' => (string)$data['category'],
            'description' => trim((string)$data['description']),
            'address' => trim((string)$data['address']),
            'landmark' => trim((string)($data['landmark'] ?? '')) ?: null,
            'reporter_name' => trim((string)$data['reporter_name']),
            'reporter_email' => $email,
            'status' => $confirmed ? Issues::OPEN : Issues::UNCONFIRMED,
            'confirmed_at' => $confirmed ? $now : null,
            'token_hash' => hash('sha256', $token),
        ] + self::location($data);

        $issue = Sequence::retry(function () use ($issues, $values) {
            return $issues->save($values + ['number' => Sequence::next($issues, 'number')]);
        });

        $photoTable = TableRegistry::get('Issues.IssuePhotos');
        foreach ($photos->store(IssuePhotos::FILE_CATEGORY) as $file) {
            $photoTable->save(['issue_id' => (int)$issue->id, 'file_id' => (int)$file->id]);
        }

        if ($confirmed) {
            $this->_mailReceived($issue, $token);
            $this->_mailJunta($issue);
        } else {
            TenantMail::send($email, sprintf('Confirme a ocorrência n.º %d', $issue->number), [
                sprintf('Olá %s,', $issue->reporter_name),
                sprintf('Recebemos a ocorrência n.º %d (%s, %s). Para que chegue à junta, confirme-a no link abaixo.', $issue->number, $issue->categoryLabel(), $issue->address),
                'O mesmo link serve para acompanhar o estado da ocorrência: guarde este email. Se não fez este pedido, ignore-o; a ocorrência não chega à junta sem confirmação.',
            ], ['label' => 'Confirmar a ocorrência', 'url' => self::followUrl($token)]);
        }

        return ['issue' => $issue, 'token' => $token];
    }

/**
 * Confirms an issue (the reporter clicked the button of the follow-up page).
 * An issue already confirmed is left as it is.
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @return bool True if it was confirmed now.
 */
    public function confirm(Entity $issue): bool {
        if ($issue->status !== Issues::UNCONFIRMED) {
            return false;
        }
        TableRegistry::get('Issues.Issues')->updateAll(
            ['status' => Issues::OPEN, 'confirmed_at' => gmdate('Y-m-d H:i:s')],
            ['id' => (int)$issue->id, 'status' => Issues::UNCONFIRMED]
        );
        $issue->status = Issues::OPEN;
        $this->_mailJunta($issue);

        return true;
    }

/**
 * Saves the junta's follow-up (status, answer, notes) and tells the reporter
 * when the status or the answer changed.
 *
 * @param \Nata\ORM\Entity $issue Issue (confirmed).
 * @param string $status New status (one of Issues::MANAGED_STATUSES).
 * @param string $response Answer to the reporter.
 * @param string $internalNotes Notes for the staff.
 * @return void
 */
    public function update(Entity $issue, string $status, string $response, string $internalNotes): void {
        $previousStatus = (string)$issue->status;
        $previousResponse = trim((string)$issue->response);
        $response = trim($response);
        $isClosing = in_array($status, [Issues::RESOLVED, Issues::REJECTED], true);

        TableRegistry::get('Issues.Issues')->save([
            'id' => (int)$issue->id,
            'status' => $status,
            'response' => $response === '' ? null : $response,
            'internal_notes' => trim($internalNotes) === '' ? null : trim($internalNotes),
            'resolved_at' => $isClosing ? ($issue->resolved_at ?? gmdate('Y-m-d H:i:s')) : null,
        ]);

        if ($status === $previousStatus && $response === $previousResponse) {
            return;
        }
        $issue->status = $status;
        $paragraphs = [
            sprintf('Olá %s,', $issue->reporter_name),
            sprintf('A ocorrência n.º %d (%s, %s) está agora: %s.', $issue->number, $issue->categoryLabel(), $issue->address, $issue->statusLabel()),
        ];
        if ($response !== '') {
            $paragraphs[] = 'Resposta da junta:' . "\n" . $response;
        }
        $paragraphs[] = 'Pode acompanhar a ocorrência no link do primeiro email que recebeu.';
        TenantMail::send((string)$issue->reporter_email, sprintf('Ocorrência n.º %d: %s', $issue->number, $issue->statusLabel()), $paragraphs);
    }

/**
 * Deletes the issues of the current tenant never confirmed by the reporter
 * and created before $before, with their photos (records and files). They
 * never reached the junta; the reporter's data is not kept.
 *
 * @param \DateTimeInterface $before Limit (UTC).
 * @return int Issues deleted.
 */
    public function purgeUnconfirmed(DateTimeInterface $before): int {
        $issues = TableRegistry::get('Issues.Issues');
        $photos = TableRegistry::get('Issues.IssuePhotos');
        $expired = $issues->find()->where([
            'Issues.status' => Issues::UNCONFIRMED,
            'Issues.created <' => $before->format('Y-m-d H:i:s'),
        ])->toArray();

        foreach ($expired as $issue) {
            $files = $photos->filesOf((int)$issue->id);
            $photos->deleteAll(['issue_id' => (int)$issue->id]);
            $issues->deleteAll(['id' => (int)$issue->id, 'status' => Issues::UNCONFIRMED]);
            foreach ($files as $file) {
                FileStorage::delete($file);
            }
        }

        return count($expired);
    }

/**
 * Location of the device, when the form brought a valid one.
 *
 * @param array $data Form fields.
 * @return array{latitude: string|null, longitude: string|null, location_accuracy: int|null}
 */
    public static function location(array $data): array {
        $latitude = filter_var($data['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($data['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($latitude === false || $longitude === false || abs($latitude) > 90 || abs($longitude) > 180) {
            return ['latitude' => null, 'longitude' => null, 'location_accuracy' => null];
        }
        $accuracy = filter_var($data['location_accuracy'] ?? null, FILTER_VALIDATE_FLOAT);

        return [
            'latitude' => number_format($latitude, 6, '.', ''),
            'longitude' => number_format($longitude, 6, '.', ''),
            'location_accuracy' => $accuracy === false || $accuracy < 0 ? null : (int)min(round($accuracy), 100000),
        ];
    }

/**
 * Follow-up link of an issue.
 *
 * @param string $token Token.
 * @return string URL.
 */
    public static function followUrl(string $token): string {
        return TenantMail::url('/ocorrencias/acompanhar/' . $token);
    }

/**
 * Email to the reporter of an issue confirmed at once (logged in).
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @param string $token Token of the follow-up link.
 * @return void
 */
    private function _mailReceived(Entity $issue, string $token): void {
        TenantMail::send((string)$issue->reporter_email, sprintf('Ocorrência n.º %d recebida', $issue->number), [
            sprintf('Olá %s,', $issue->reporter_name),
            sprintf('A ocorrência n.º %d (%s, %s) chegou à junta. Vai receber um email quando o estado mudar.', $issue->number, $issue->categoryLabel(), $issue->address),
        ], ['label' => 'Acompanhar a ocorrência', 'url' => self::followUrl($token)]);
    }

/**
 * Email to the junta (the tenant's address) about a confirmed issue.
 *
 * @param \Nata\ORM\Entity $issue Issue.
 * @return void
 */
    private function _mailJunta(Entity $issue): void {
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail === '') {
            return;
        }
        TenantMail::send($juntaEmail, sprintf('Nova ocorrência n.º %d: %s', $issue->number, $issue->categoryLabel()), [
            sprintf('%s reportou uma ocorrência: %s, %s.', $issue->reporter_name, $issue->categoryLabel(), $issue->address),
            (string)$issue->description,
        ], ['label' => 'Ver na gestão', 'url' => TenantMail::url('/gestao/ocorrencias/' . $issue->id)], (string)$issue->reporter_email);
    }

}
