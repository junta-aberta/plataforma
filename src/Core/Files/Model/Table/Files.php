<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files\Model\Table;

use App\Core\Files\FileStorage;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Files stored by each tenant (attachments, PDFs, photos, public images):
 * the store and the key of the bytes, the original name, the sha256, the
 * size of an image, metadata and the record the file belongs to
 * (attached_to_*), as in marcarte. See App\Core\Files\FileStorage.
 *
 * Domain table: a file of another tenant is never found.
 */
class Files extends TenantScopedTable {

/**
 * Private file with this UUID, on the current tenant.
 *
 * @param string $uuid File UUID.
 * @return \Nata\ORM\Entity|null
 */
    public function privateByUuid(string $uuid): ?Entity {
        return $this->find()->where(['Files.uuid' => $uuid, 'Files.store' => FileStorage::PRIVATE])->first() ?: null;
    }

}
