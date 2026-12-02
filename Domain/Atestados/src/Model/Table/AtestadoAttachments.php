<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\TableRegistry;

/**
 * Documents sent with an atestado request: table atestado_attachments (domain
 * table, scoped by tenant). The files are private files (category
 * 'atestado_attachments').
 */
class AtestadoAttachments extends TenantScopedTable {

/**
 * File category of the attachments (FilePolicy in the module's bootstrap).
 *
 * @var string
 */
    public const FILE_CATEGORY = 'atestado_attachments';

/**
 * Files (records of the files table) attached to a request.
 *
 * @param int $requestId Request.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function filesOf(int $requestId): array {
        $fileIds = [];
        foreach ($this->find()->where(['AtestadoAttachments.atestado_request_id' => $requestId])->toArray() as $attachment) {
            $fileIds[] = (int)$attachment->file_id;
        }
        if ($fileIds === []) {
            return [];
        }

        return TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => $fileIds])->order(['Files.id' => 'ASC'])->toArray();
    }

}
