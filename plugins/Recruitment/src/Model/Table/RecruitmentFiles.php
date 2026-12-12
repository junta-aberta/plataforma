<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Recruitment\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\TableRegistry;

/**
 * Documents of the procedimentos concursais: table recruitment_files (domain
 * table, scoped by tenant). Private files (category 'recruitment'), served by
 * the Files controller while their procedure is published (FilePolicy in the
 * module's bootstrap).
 */
class RecruitmentFiles extends TenantScopedTable {

/**
 * File category of the documents.
 *
 * @var string
 */
    public const FILE_CATEGORY = 'recruitment';

/**
 * Kinds of document, in the order of a procedure: stored value => label
 * (pt-PT), the title of a document without its own.
 *
 * @var array<string, string>
 */
    public const KINDS = [
        'notice' => 'Aviso de abertura',
        'criteria' => 'Ata do júri com os critérios de avaliação',
        'admitted' => 'Lista de candidatos admitidos e excluídos',
        'results' => 'Resultados dos métodos de seleção',
        'ranking' => 'Lista unitária de ordenação final',
        'minutes' => 'Ata do júri',
        'other' => 'Outro documento',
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
 * Documents of some procedures, with their file, by day of publication:
 * procedure id => list of ['row' => recruitment_files row, 'file' => files
 * row, 'title' => title shown].
 *
 * @param array<int, int> $procedureIds Procedures.
 * @return array<int, array<int, array{row: \Nata\ORM\Entity, file: \Nata\ORM\Entity, title: string}>>
 */
    public function ofProcedures(array $procedureIds): array {
        if ($procedureIds === []) {
            return [];
        }
        $rows = $this->find()->where(['RecruitmentFiles.procedure_id IN' => $procedureIds])
            ->order(['RecruitmentFiles.published_on' => 'ASC', 'RecruitmentFiles.id' => 'ASC'])->toArray();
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
                $title = trim((string)$row->title);
                $documents[(int)$row->procedure_id][] = [
                    'row' => $row,
                    'file' => $files[(int)$row->file_id],
                    'title' => $title !== '' ? $title : (self::KINDS[(string)$row->kind] ?? 'Documento'),
                ];
            }
        }

        return $documents;
    }

}
