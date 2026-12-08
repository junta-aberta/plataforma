<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Documents issued for the requests of the services that issue one
 * (atestados, declarações): table service_documents (domain table, scoped by
 * tenant). Number n/year per tenant and a verification code; the PDF is a
 * private file (category 'service_documents').
 */
class ServiceDocuments extends TenantScopedTable {

/**
 * File category of the PDFs (FilePolicy in the module's bootstrap).
 *
 * @var string
 */
    public const FILE_CATEGORY = 'service_documents';

/**
 * File category of the scanned signature (never served: only in the PDFs).
 *
 * @var string
 */
    public const SIGNATURE_CATEGORY = 'service_signature';

/**
 * Types of the scanned signature.
 *
 * @var array<string, string>
 */
    public const SIGNATURE_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg'];

/**
 * Maximum size of the scanned signature.
 *
 * @var int
 */
    public const SIGNATURE_MAX_BYTES = 2 * 1024 * 1024;

/**
 * Letters of the verification codes (no 0/O nor 1/I, easy to read and type).
 *
 * @var string
 */
    public const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/**
 * Document of a verification code, typed with or without dashes, in any case.
 *
 * @param string $code Code.
 * @return \Nata\ORM\Entity|null
 */
    public function byVerificationCode(string $code): ?Entity {
        $code = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $code));
        if (!preg_match('/^[' . self::CODE_ALPHABET . ']{12}$/', $code)) {
            return null;
        }

        return $this->find()->where(['ServiceDocuments.verification_code' => $code])->first() ?: null;
    }

/**
 * Document of a request, or null.
 *
 * @param int $requestId Request.
 * @return \Nata\ORM\Entity|null
 */
    public function ofRequest(int $requestId): ?Entity {
        return $this->find()->where(['ServiceDocuments.service_request_id' => $requestId])->first() ?: null;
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

}
