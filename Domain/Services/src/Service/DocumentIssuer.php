<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Service;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Content\Sequence;
use App\Core\Files\FileStorage;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Tenancy\TenantContext;
use Domain\Services\Model\Table\ServiceDocuments;
use Domain\Services\Model\Table\ServiceRequests;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * The document of a request of a service that issues one (atestados,
 * declarações): number n/year per tenant, verification code, PDF stored as a
 * private file. The request is concluded afterwards (conclude()), which tells
 * the fregues; it is audited.
 */
class DocumentIssuer {

/**
 * What still prevents the document of a request: the signatory, the checks
 * at the counter, placeholders of the text that are not questions of the
 * service, a request already closed or already with its document.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param \Nata\ORM\Entity $service Its service.
 * @return array<int, string> Messages (pt-PT); empty when it can be issued.
 */
    public function problems(Entity $request, Entity $service): array {
        if (!$service->issuesDocument()) {
            return ['Este serviço não emite documento.'];
        }
        if (TableRegistry::get('Services.ServiceDocuments')->ofRequest((int)$request->id) !== null) {
            return ['O documento deste pedido já foi emitido.'];
        }
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        if ($item !== null && in_array((string)$item->status, InboxItems::CLOSED, true)) {
            return ['Este pedido já está fechado.'];
        }
        $problems = [];
        if (DocumentPdf::settings()['signatory_name'] === '') {
            $problems[] = 'O administrador da junta ainda não definiu quem assina os documentos (Serviços, «Assinatura dos documentos»).';
        }
        $missingCheck = OnlineRequests::missingCheck($request, $service);
        if ($missingCheck !== null) {
            $problems[] = $missingCheck;
        }
        $fieldKeys = array_map(fn ($field) => (string)$field->field_key, TableRegistry::get('Services.ServiceFields')->ofService((int)$service->id));
        $unknown = $service->unknownPlaceholders($fieldKeys);
        if ($unknown !== []) {
            $problems[] = sprintf('O texto do documento usa %s, que não %s deste serviço. Corrija o texto na configuração do serviço.', '{' . implode('}, {', $unknown) . '}', count($unknown) === 1 ? 'é uma pergunta' : 'são perguntas');
        }

        return $problems;
    }

/**
 * Issues the document of a request (it stays open: conclude() closes it).
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param \Nata\ORM\Entity $service Its service.
 * @param \Nata\ORM\Entity $staff Who issues it.
 * @return \Nata\ORM\Entity The document.
 * @throws \RuntimeException Something prevents it (problems()).
 */
    public function issue(Entity $request, Entity $service, Entity $staff): Entity {
        $problems = $this->problems($request, $service);
        if ($problems !== []) {
            throw new RuntimeException('The document cannot be issued: ' . implode(' ', $problems));
        }
        $table = TableRegistry::get('Services.ServiceDocuments');
        $year = (int)gmdate('Y');
        $issuedAt = gmdate('Y-m-d H:i:s');
        $document = Sequence::retry(fn () => $table->save([
            'service_request_id' => (int)$request->id,
            'year' => $year,
            'number' => Sequence::next($table, 'number', ['ServiceDocuments.year' => $year]),
            'verification_code' => ServiceDocuments::newCode(),
            'title' => (string)($service->document_title ?: $service->title),
            'holder_name' => (string)$request->name,
            'issued_at' => $issuedAt,
            'issued_by' => (int)$staff->id,
        ]));

        $paragraphs = $service->documentParagraphs($request, TenantContext::current());
        $pdfPath = tempnam(TMP, 'documento');
        try {
            file_put_contents($pdfPath, (new DocumentPdf())->render($document, $paragraphs));
            $fileName = sprintf('%s-%d-%d.pdf', $service->slug, $document->number, $document->year);
            $file = FileStorage::storePrivate($pdfPath, $fileName, ServiceDocuments::FILE_CATEGORY, 'application/pdf');
        } finally {
            if (is_file($pdfPath)) {
                unlink($pdfPath);
            }
        }
        $table->updateAll(['file_id' => (int)$file->id], ['id' => (int)$document->id]);
        $document->set('file_id', (int)$file->id);

        AuditLogger::event('services.document_issued', Actor::user($staff), TenantContext::id(), 'Service document issued', [
            'service_request_id' => (int)$request->id,
            'reference' => $document->reference(),
        ]);
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        if ($item !== null) {
            Inbox::record($item, InboxEvents::ACTION, (int)$staff->id, ['body' => sprintf('Emitiu o %s n.º %s', self::lowerFirst((string)$document->title), $document->reference())]);
        }

        return $document;
    }

/**
 * Concludes a request whose document was issued: the fregues gets the email
 * of the new status with the document's number and verification code.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @param \Nata\ORM\Entity $document Its document.
 * @param \Nata\ORM\Entity $staff Who concludes it.
 * @return void
 */
    public function conclude(Entity $request, Entity $document, Entity $staff): void {
        $item = Inbox::forSource(ServiceRequests::INBOX_TYPE, (int)$request->id);
        if ($item === null) {
            return;
        }
        Inbox::setStatus($item, InboxItems::DONE, [
            sprintf('O documento (%s n.º %s) está pronto: pode descarregá-lo na página do pedido.', $document->title, $document->reference()),
            sprintf('Quem o receber pode confirmar que é verdadeiro com o código %s, na página de verificação de documentos da junta.', $document->formattedCode()),
        ], (int)$staff->id);
    }

/**
 * A title with its first letter in lower case ("Atestado de residência" →
 * "atestado de residência"), for the middle of a sentence.
 *
 * @param string $title Title.
 * @return string
 */
    public static function lowerFirst(string $title): string {
        return mb_strtolower(mb_substr($title, 0, 1)) . mb_substr($title, 1);
    }

}
