<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\TableRegistry;

/**
 * Documents attached to a request: table service_request_files (domain table,
 * scoped by tenant). The files are private (category 'service_requests').
 */
class ServiceRequestFiles extends TenantScopedTable {

/**
 * File category of the attachments (FilePolicy in the module's bootstrap).
 *
 * @var string
 */
    public const FILE_CATEGORY = 'service_requests';

/**
 * Files (records of the files table) attached to a request.
 *
 * @param int $requestId Request.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function filesOf(int $requestId): array {
        $fileIds = [];
        foreach ($this->find()->where(['ServiceRequestFiles.service_request_id' => $requestId])->order(['ServiceRequestFiles.id' => 'ASC'])->toArray() as $attachment) {
            $fileIds[] = (int)$attachment->file_id;
        }
        if ($fileIds === []) {
            return [];
        }

        return TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => $fileIds])->order(['Files.id' => 'ASC'])->toArray();
    }

}
