<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Issues\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\TableRegistry;

/**
 * Photos of an issue: table issue_photos (domain table, scoped by tenant). The
 * files themselves are private files (category 'issues').
 */
class IssuePhotos extends TenantScopedTable {

/**
 * File category of the photos (FilePolicy in the module's bootstrap).
 *
 * @var string
 */
    public const FILE_CATEGORY = 'issues';

/**
 * Files (records of the files table) of the photos of an issue.
 *
 * @param int $issueId Issue.
 * @return array<int, \Nata\ORM\Entity>
 */
    public function filesOf(int $issueId): array {
        $fileIds = [];
        foreach ($this->find()->where(['IssuePhotos.issue_id' => $issueId])->order(['IssuePhotos.id' => 'ASC'])->toArray() as $photo) {
            $fileIds[] = (int)$photo->file_id;
        }
        if ($fileIds === []) {
            return [];
        }

        return TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => $fileIds])->order(['Files.id' => 'ASC'])->toArray();
    }

}
