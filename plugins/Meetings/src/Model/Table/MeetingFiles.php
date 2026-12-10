<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\TableRegistry;

/**
 * Documents of the meetings: table meeting_files (domain table, scoped by
 * tenant). Private files (category 'meetings'), served by the Files controller
 * while their meeting is published (FilePolicy in the module's bootstrap).
 */
class MeetingFiles extends TenantScopedTable {

/**
 * File category of the documents of the meetings.
 *
 * @var string
 */
    public const FILE_CATEGORY = 'meetings';

/**
 * Kinds of document, in the order they are shown: stored value => label
 * (pt-PT). A meeting has at most one convocation and one minutes.
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'convocation' => 'Convocatória',
        'minutes' => 'Ata',
        'other' => 'Outros documentos',
    ];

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
 * Documents of some meetings, with their file: meeting id => kind => list of
 * ['row' => meeting_files row, 'file' => files row], in the order of KINDS.
 *
 * @param array<int, int> $meetingIds Meetings.
 * @return array<int, array<string, array<int, array{row: \Nata\ORM\Entity, file: \Nata\ORM\Entity}>>>
 */
    public function ofMeetings(array $meetingIds): array {
        if ($meetingIds === []) {
            return [];
        }
        $rows = $this->find()->where(['MeetingFiles.meeting_id IN' => $meetingIds])
            ->order(['MeetingFiles.position' => 'ASC', 'MeetingFiles.id' => 'ASC'])->toArray();
        if ($rows === []) {
            return [];
        }
        $files = [];
        foreach (TableRegistry::get('Files.Files')->find()->where(['Files.id IN' => array_map(fn ($row) => (int)$row->file_id, $rows)])->toArray() as $file) {
            $files[(int)$file->id] = $file;
        }
        $documents = [];
        foreach ($rows as $row) {
            if (isset($files[(int)$row->file_id])) {
                $documents[(int)$row->meeting_id][(string)$row->kind][] = ['row' => $row, 'file' => $files[(int)$row->file_id]];
            }
        }
        foreach ($documents as $meetingId => $byKind) {
            $documents[$meetingId] = array_merge(array_intersect_key(array_fill_keys(array_keys(self::KINDS), null), $byKind), $byKind);
        }

        return $documents;
    }

}
