<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documents\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Query;
use Nata\ORM\TableRegistry;

/**
 * Documents: table documents (domain table, scoped by tenant).
 *
 * A document is public from its published_at (UTC) on; without it, it is a
 * draft. Its file is a private file (category 'documents') that the Files
 * controller serves only while the document is public (FilePolicy in the
 * module's bootstrap).
 */
class Documents extends TenantScopedTable {

/**
 * File category of the documents.
 *
 * @var string
 */
    public const FILE_CATEGORY = 'documents';

/**
 * Accepted files: PDF and the office formats juntas publish.
 *
 * @var array<string, string>
 */
    public const FILE_TYPES = [
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.oasis.opendocument.text' => 'odt',
        'application/vnd.oasis.opendocument.spreadsheet' => 'ods',
    ];

/**
 * Published documents, newest first.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options (`now`: DateTimeInterface, for tests).
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        $now = $options['now'] ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return $query
            ->where([
                'Documents.published_at IS NOT' => null,
                'Documents.published_at <=' => $now->format('Y-m-d H:i:s'),
            ])
            ->order(['Documents.published_at' => 'DESC', 'Documents.id' => 'DESC']);
    }

/**
 * Years with published documents, newest first (filter of the public list).
 *
 * @return array<int, int>
 */
    public function publishedYears(): array {
        $years = [];
        foreach ($this->find('published')->select(['Documents.published_at'])->hydrate(false)->toArray() as $row) {
            $years[(int)substr((string)$row['published_at'], 0, 4)] = true;
        }
        krsort($years);

        return array_keys($years);
    }

/**
 * Files of some documents, by id (to show their size and link).
 *
 * @param array<int, \Nata\ORM\Entity> $documents Documents.
 * @return array<int, \Nata\ORM\Entity> File id => record in files.
 */
    public function filesOf(array $documents): array {
        $fileIds = array_values(array_unique(array_map(fn ($document) => (int)$document->file_id, $documents)));
        if ($fileIds === []) {
            return [];
        }
        $files = [];
        foreach (TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => $fileIds])->toArray() as $file) {
            $files[(int)$file->id] = $file;
        }

        return $files;
    }

}
