<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Service;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Content\Sequence;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use Domain\Atestados\Model\Table\AtestadoAttachments;
use Domain\Atestados\Model\Table\AtestadoRequests;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * The life of an atestado request: submitted by a fregues, then issued (number
 * per year, verification code, PDF) or refused by the junta. Each step sends
 * its email; issuing and refusing are audited.
 */
class AtestadoService {

/**
 * Letters of the verification codes (no 0/O nor 1/I, easy to read and type).
 *
 * @var string
 */
    public const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/**
 * Saves a request of a fregues with its documents and tells the fregues and
 * the junta.
 *
 * @param \Nata\ORM\Entity $user Fregues.
 * @param array $data Fields of the form.
 * @param \App\Core\Files\Uploads $attachments Accepted documents.
 * @return \Nata\ORM\Entity The request.
 */
    public function submit(Entity $user, array $data, Uploads $attachments): Entity {
        $request = TableRegistry::get('Atestados.AtestadoRequests')->save([
            'user_id' => (int)$user->id,
            'type' => (string)$data['type'],
            'full_name' => trim((string)$data['full_name']),
            'tax_number' => preg_replace('/\D/', '', (string)$data['tax_number']),
            'address' => trim((string)$data['address']),
            'resident_since' => ((int)($data['resident_since'] ?? 0)) ?: null,
            'purpose' => trim((string)$data['purpose']),
            'details' => trim((string)($data['details'] ?? '')) ?: null,
            'status' => AtestadoRequests::SUBMITTED,
        ]);

        $attachmentTable = TableRegistry::get('Atestados.AtestadoAttachments');
        foreach ($attachments->store(AtestadoAttachments::FILE_CATEGORY) as $file) {
            $attachmentTable->save(['atestado_request_id' => (int)$request->id, 'file_id' => (int)$file->id]);
        }

        TenantMail::send((string)$user->email, 'Pedido de atestado recebido', [
            sprintf('Olá %s,', $user->name),
            sprintf('Recebemos o seu pedido de %s. A junta vai analisá-lo e enviamos-lhe um email quando estiver pronto.', mb_strtolower($request->typeLabel())),
        ], ['label' => 'Ver os meus pedidos', 'url' => TenantMail::url('/atestados')]);
        $juntaEmail = (string)TenantContext::current()->email;
        if ($juntaEmail !== '') {
            TenantMail::send($juntaEmail, 'Novo pedido: ' . $request->typeLabel(), [
                sprintf('%s pediu um %s.', $request->full_name, mb_strtolower($request->typeLabel())),
            ], ['label' => 'Ver na gestão', 'url' => TenantMail::url('/gestao/atestados/' . $request->id)]);
        }

        return $request;
    }

/**
 * Issues a submitted request: number n/year, verification code, PDF stored as
 * a private file; the fregues gets an email.
 *
 * @param \Nata\ORM\Entity $request Request (submitted).
 * @param \Nata\ORM\Entity $staff Who issues it.
 * @return \Nata\ORM\Entity The issued request.
 * @throws \RuntimeException The request is not waiting.
 */
    public function issue(Entity $request, Entity $staff): Entity {
        if ($request->status !== AtestadoRequests::SUBMITTED) {
            throw new RuntimeException('Only a submitted request can be issued.');
        }
        $table = TableRegistry::get('Atestados.AtestadoRequests');
        $year = (int)gmdate('Y');
        $issuedAt = gmdate('Y-m-d H:i:s');

        $request = Sequence::retry(function () use ($table, $request, $staff, $year, $issuedAt) {
            $request->set([
                'status' => AtestadoRequests::ISSUED,
                'year' => $year,
                'number' => Sequence::next($table, 'number', ['AtestadoRequests.year' => $year]),
                'verification_code' => self::newCode(),
                'issued_at' => $issuedAt,
                'decided_by' => (int)$staff->id,
            ]);

            return $table->save($request);
        });

        $pdfPath = tempnam(TMP, 'atestado');
        try {
            file_put_contents($pdfPath, (new AtestadoPdf())->render($request));
            $file = FileStorage::storePrivate($pdfPath, sprintf('atestado-%d-%d.pdf', $request->number, $request->year), AtestadoRequests::FILE_CATEGORY, 'application/pdf');
        } finally {
            if (is_file($pdfPath)) {
                unlink($pdfPath);
            }
        }
        $table->updateAll(['file_id' => (int)$file->id], ['id' => (int)$request->id]);
        $request->set('file_id', (int)$file->id);

        AuditLogger::event('atestados.issued', Actor::user($staff), TenantContext::id(), 'Atestado issued', [
            'atestado_request_id' => (int)$request->id,
            'reference' => $request->reference(),
        ]);
        $this->_mailFregues($request, 'O seu atestado está pronto', [
            sprintf('O %s n.º %s está pronto. Pode descarregá-lo na sua área do site.', mb_strtolower($request->typeLabel()), $request->reference()),
            sprintf('Quem o receber pode confirmar que é verdadeiro com o código %s, na página de verificação de atestados da junta.', $request->formattedCode()),
        ]);

        return $request;
    }

/**
 * Refuses a submitted request, with the reason the fregues will read.
 *
 * @param \Nata\ORM\Entity $request Request (submitted).
 * @param \Nata\ORM\Entity $staff Who refuses it.
 * @param string $reason Reason.
 * @return void
 * @throws \RuntimeException The request is not waiting.
 */
    public function reject(Entity $request, Entity $staff, string $reason): void {
        if ($request->status !== AtestadoRequests::SUBMITTED) {
            throw new RuntimeException('Only a submitted request can be refused.');
        }
        TableRegistry::get('Atestados.AtestadoRequests')->updateAll([
            'status' => AtestadoRequests::REJECTED,
            'rejection_reason' => trim($reason),
            'decided_by' => (int)$staff->id,
        ], ['id' => (int)$request->id, 'status' => AtestadoRequests::SUBMITTED]);
        $request->set('status', AtestadoRequests::REJECTED);

        AuditLogger::event('atestados.rejected', Actor::user($staff), TenantContext::id(), 'Atestado request refused', [
            'atestado_request_id' => (int)$request->id,
        ]);
        $this->_mailFregues($request, 'Pedido de atestado recusado', [
            sprintf('O seu pedido de %s não pôde ser aceite.', mb_strtolower($request->typeLabel())),
            'Motivo:' . "\n" . trim($reason),
            'Se tiver dúvidas, responda a este email ou contacte a junta.',
        ]);
    }

/**
 * A new random verification code (12 characters of CODE_ALPHABET, ~60 bits).
 *
 * @return string
 */
    public static function newCode(): string {
        $code = '';
        $last = strlen(self::CODE_ALPHABET) - 1;
        for ($index = 0; $index < 12; $index++) {
            $code .= self::CODE_ALPHABET[random_int(0, $last)];
        }

        return $code;
    }

/**
 * Email to the fregues who made a request.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param string $subject Subject.
 * @param array<int, string> $paragraphs Body after the greeting.
 * @return void
 */
    private function _mailFregues(Entity $request, string $subject, array $paragraphs): void {
        $user = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => (int)$request->user_id])->first();
        if ($user === null) {
            return;
        }
        TenantMail::send((string)$user->email, $subject, array_merge([sprintf('Olá %s,', $user->name)], $paragraphs), [
            'label' => 'Ver os meus pedidos',
            'url' => TenantMail::url('/atestados'),
        ]);
    }

}
