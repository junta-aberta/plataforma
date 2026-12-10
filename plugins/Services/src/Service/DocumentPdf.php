<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Service;

use App\Core\Features\Features;
use App\Core\Files\FileStorage;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use App\View\Helper\Content;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Nata\View\ViewBuilder;

/**
 * PDF of a document issued by a service (A4): the tenant's coat of arms and
 * name, the title and the text of the service (with the request's data),
 * place and date, the signatory with the scanned signature, and the number,
 * the verification code and a QR code of the verification page. Everything
 * that changes is configuration (tenant, service, signatory).
 *
 * Remote resources are disabled: every image goes in as a data URI.
 */
class DocumentPdf {

/**
 * PDF bytes.
 *
 * @param \Nata\ORM\Entity $document Issued document.
 * @param array<int, string> $paragraphs Text (Service::documentParagraphs()).
 * @return string PDF.
 */
    public function render(Entity $document, array $paragraphs): string {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('tempDir', TMP);
        $options->set('fontCache', TMP);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($document, $paragraphs), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string)$dompdf->output();
    }

/**
 * HTML of the PDF.
 *
 * @param \Nata\ORM\Entity $document Issued document.
 * @param array<int, string> $paragraphs Text.
 * @return string HTML.
 */
    public function html(Entity $document, array $paragraphs): string {
        $settings = self::settings();
        $verifyUrl = TenantMail::url('/servicos/verificar/' . $document->verification_code);

        $view = ViewBuilder::build('Smarty');
        $view->channel('pdf');
        $view->plugin('Services');
        $view->set([
            'document' => $document,
            'paragraphs' => array_map(fn (string $paragraph) => explode("\n", $paragraph), $paragraphs),
            'tenant' => TenantContext::current(),
            'coat_of_arms' => $this->_coatOfArms(),
            'signature' => $this->_signature($settings['signature_file_id']),
            'signatory_name' => $settings['signatory_name'],
            'signatory_role' => $settings['signatory_role'],
            'issued_on' => Content::format($document->issued_at, 'date'),
            'verify_page' => TenantMail::url('/servicos/verificar'),
            // SVG (the library's default output), as a data URI that Dompdf draws.
            'qr_code' => (string)(new QRCode(new QROptions([
                'outputBase64' => true,
                'scale' => 4,
            ])))->render($verifyUrl),
        ]);

        return $view->render('/document', false);
    }

/**
 * Signatory of the documents of the current tenant (feature config of
 * 'services', set in /gestao/servicos/assinatura).
 *
 * @return array{signatory_name: string, signatory_role: string, signature_file_id: int|null}
 */
    public static function settings(): array {
        $config = Features::config('services');

        return [
            'signatory_name' => (string)($config['signatory_name'] ?? ''),
            'signatory_role' => (string)(($config['signatory_role'] ?? '') ?: 'O Presidente da Junta de Freguesia'),
            'signature_file_id' => isset($config['signature_file_id']) ? (int)$config['signature_file_id'] : null,
        ];
    }

/**
 * Coat of arms as a data URI (public file of the tenant), or null.
 *
 * @return string|null
 */
    private function _coatOfArms(): ?string {
        $relativePath = (string)TenantContext::current()->coat_of_arms_path;
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return null;
        }

        return self::_dataUri(FileStorage::localPath($relativePath, FileStorage::PUBLIC));
    }

/**
 * Scanned signature as a data URI (private file), or null.
 *
 * @param int|null $fileId File of the signature.
 * @return string|null
 */
    private function _signature(?int $fileId): ?string {
        if ($fileId === null) {
            return null;
        }
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.id' => $fileId])->first();

        return $file === null ? null : self::_dataUri(FileStorage::localPath((string)$file->path, (string)$file->store));
    }

/**
 * Data URI of an image file (PNG, JPEG or SVG), or null.
 *
 * @param string|null $path File (null: none).
 * @return string|null
 */
    private static function _dataUri(?string $path): ?string {
        if ($path === null || !is_file($path)) {
            return null;
        }
        $mime = (string)mime_content_type($path);
        if (str_ends_with(strtolower($path), '.svg')) {
            $mime = 'image/svg+xml';
        }
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/svg+xml'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($path));
    }

}
