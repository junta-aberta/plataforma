<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Documents\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use Domain\Documents\Model\Table\Documents as DocumentsTable;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Documents: management (/gestao/documentos). Each document has one file: it
 * is required when the document is created and can be replaced when it is
 * edited (the old file is deleted).
 */
class Documents extends App {

    use ManagesContent;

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
 * File sent with the form (checked in _contentErrors()).
 *
 * @var \App\Core\Files\Uploads|null
 */
    private ?Uploads $_upload = null;

/**
 * File replaced on save (deleted after the save).
 *
 * @var int|null
 */
    private ?int $_replacedFileId = null;

/**
 * List of the documents (drafts, scheduled and published).
 *
 * @return void
 */
    public function index(): void {
        $rows = $this->_contentIndex();
        $this->set('files', TableRegistry::get('Documents.Documents')->filesOf($rows));
    }

/**
 * New document.
 *
 * @return mixed
 */
    public function add() {
        $this->_setFileVars(null);

        return $this->_contentEdit(null);
    }

/**
 * Edit a document.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $document = $this->_contentRow(TableRegistry::get('Documents.Documents'), (int)$id);
        $this->_setFileVars($document);

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a document and its file (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Documents.Documents',
            'form' => 'Documents.Document/Main',
            'url' => '/gestao/documentos',
            'order' => ['Documents.published_at IS NULL' => 'DESC', 'Documents.published_at' => 'DESC', 'Documents.id' => 'DESC'],
            'titles' => [
                'index' => 'Documentos',
                'add' => 'Novo documento',
                'edit' => 'Editar documento',
                'delete' => 'Apagar documento',
            ],
            'messages' => [
                'saved' => 'Documento guardado.',
                'deleted' => 'Documento apagado.',
                'notFound' => 'Documento não encontrado.',
            ],
        ];
    }

/**
 * The category must be one of the list; the file must be acceptable, and a new
 * document must have one.
 *
 * @param \Nata\ORM\Entity $entity Document.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!array_key_exists((string)$entity->get('category'), (array)Configure::read('Documents.categories'))) {
            $errors['category'] = 'Escolha a categoria.';
        }
        $this->_upload = new Uploads('file', self::FILE_TYPES, 1, (int)Configure::read('Documents.maxFileBytes'));
        $fileError = $this->_upload->error();
        if ($fileError === null && $this->_upload->count() === 0 && empty($entity->get('file_id'))) {
            $fileError = 'Escolha o ficheiro do documento.';
        }
        if ($fileError !== null) {
            $this->set('file_error', $fileError);
            $errors['form_error'] = 'Veja o problema no ficheiro.';
        }

        return $errors;
    }

/**
 * Stores the new file, if one was sent, and keeps the old one to delete.
 *
 * @param \Nata\ORM\Entity $entity Document.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if ($this->_upload === null || $this->_upload->count() === 0) {
            return;
        }
        $this->_replacedFileId = $entity->get('file_id') ? (int)$entity->get('file_id') : null;
        $entity->set('file_id', (int)$this->_upload->store(DocumentsTable::FILE_CATEGORY)[0]->id);
    }

/**
 * Deletes the file a new one replaced.
 *
 * @param \Nata\ORM\Entity $entity Document.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        if ($this->_replacedFileId !== null) {
            $this->_deleteFile($this->_replacedFileId);
        }
    }

/**
 * Deletes the file of a deleted document.
 *
 * @param \Nata\ORM\Entity $entity Document.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_deleteFile((int)$entity->get('file_id'));
    }

/**
 * Variables of the file input.
 *
 * @param \Nata\ORM\Entity|null $document Document being edited.
 * @return void
 */
    private function _setFileVars(?Entity $document): void {
        $current = $document === null ? null : (TableRegistry::get('Documents.Documents')->filesOf([$document])[(int)$document->file_id] ?? null);
        $this->set([
            'current_file' => $current,
            'file_error' => null,
            'file_accept' => Uploads::acceptAttribute(self::FILE_TYPES),
            'file_types' => Uploads::typeList(self::FILE_TYPES),
            'max_file_megabytes' => intdiv((int)Configure::read('Documents.maxFileBytes'), 1024 * 1024),
        ]);
    }

/**
 * Deletes a file of the tenant, if it exists.
 *
 * @param int $fileId File.
 * @return void
 */
    private function _deleteFile(int $fileId): void {
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.id' => $fileId])->first();
        if ($file !== null) {
            FileStorage::delete($file);
        }
    }

}
