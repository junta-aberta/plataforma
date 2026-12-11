<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Recruitment\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Calendar\BusinessDays;
use App\Core\Content\Slugs;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;
use Recruitment\Model\Table\RecruitmentFiles;
use Recruitment\Model\Table\RecruitmentProcedures;

/**
 * Procedimentos concursais: management (/gestao/recrutamento). A procedure
 * is made with its notice and completed, along the way, with the documents
 * published on the site (lists, minutes of the jury, final ranking): one
 * per save, each with its kind, title and day of publication.
 */
class Recruitment extends App {

    use ManagesContent;

/**
 * Fields of the new document, not columns of the procedure.
 *
 * @var array<int, string>
 */
    private const DOCUMENT_FIELDS = ['document_kind', 'document_title', 'document_on', 'document'];

/**
 * The document sent with the form (checked in _contentErrors()).
 *
 * @var \App\Core\Files\Uploads|null
 */
    private ?Uploads $_upload = null;

/**
 * Kind, title and day of the new document, read before the save.
 *
 * @var array{kind: string, title: string|null, on: string}|null
 */
    private ?array $_document = null;

/**
 * List of the procedures, the latest first, with their status.
 *
 * @return void
 */
    public function index(): void {
        $rows = $this->_contentIndex();
        $this->set('documents', TableRegistry::get('Recruitment.RecruitmentFiles')->ofProcedures(array_map(fn ($row) => (int)$row->id, $rows)));
    }

/**
 * New procedure.
 *
 * @return mixed
 */
    public function add() {
        $this->set('documents', []);

        return $this->_contentEdit(null);
    }

/**
 * Edit a procedure and add its documents.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->set('documents', TableRegistry::get('Recruitment.RecruitmentFiles')->ofProcedures([(int)$id])[(int)$id] ?? []);

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a procedure and the files of its documents (confirmation, then
 * POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $documents = $this->request->is('post') ? TableRegistry::get('Recruitment.RecruitmentFiles')->ofProcedures([(int)$id])[(int)$id] ?? [] : [];
        $result = $this->_contentDelete((int)$id);
        foreach ($documents as $document) {
            FileStorage::delete($document['file']);
        }

        return $result;
    }

/**
 * Removes one document and its file (POST with CSRF, from the procedure's
 * edit page).
 *
 * @param string|null $id Row of recruitment_files.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 * @throws \NotFoundException Unknown (or of another tenant).
 */
    public function deleteFile($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Remover» da página do procedimento.');
        }
        $table = TableRegistry::get('Recruitment.RecruitmentFiles');
        $row = $table->find()->where(['RecruitmentFiles.id' => (int)$id])->first();
        if ($row === null) {
            throw new NotFoundException('Documento não encontrado.');
        }
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$row->file_id])->first();
        $table->delete($row);
        if ($file !== null) {
            FileStorage::delete($file);
        }
        $this->_putFlash('Documento removido.');

        return $this->_redirectTo('/gestao/recrutamento/' . $row->procedure_id . '/editar');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Recruitment.RecruitmentProcedures',
            'form' => 'Recruitment.RecruitmentProcedure/Main',
            'url' => '/gestao/recrutamento',
            'order' => ['RecruitmentProcedures.applications_from' => 'DESC', 'RecruitmentProcedures.id' => 'DESC'],
            'titles' => [
                'index' => 'Recrutamento',
                'add' => 'Novo procedimento concursal',
                'edit' => 'Editar procedimento concursal',
                'delete' => 'Apagar procedimento concursal',
            ],
            'messages' => [
                'saved' => 'Procedimento guardado.',
                'deleted' => 'Procedimento apagado.',
                'notFound' => 'Procedimento não encontrado.',
            ],
            'defaults' => [
                'positions' => 1,
                'employment' => 'indefinite',
                'stage' => 'in_progress',
                'published' => 1,
                'document_kind' => 'notice',
                'document_on' => BusinessDays::today(),
            ],
        ];
    }

/**
 * After saving, the procedure's page again, to add the next document.
 *
 * @param \Nata\ORM\Entity $entity Saved procedure.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return '/gestao/recrutamento/' . $entity->id . '/editar';
    }

/**
 * The lists, the number of posts, the dates and the document.
 *
 * @param \Nata\ORM\Entity $entity Procedure.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!isset(RecruitmentProcedures::EMPLOYMENT[(string)$entity->get('employment')])) {
            $errors['employment'] = 'Escolha o vínculo.';
        }
        if (!isset(RecruitmentProcedures::STAGES[(string)$entity->get('stage')])) {
            $errors['stage'] = 'Escolha o estado.';
        }
        $positions = trim((string)$entity->get('positions'));
        if (!ctype_digit($positions) || (int)$positions < 1 || (int)$positions > 999) {
            $errors['positions'] = 'Escreva o número de postos de trabalho (1 ou mais).';
        }
        $from = RecruitmentProcedures::ymd($entity->get('applications_from'));
        $until = RecruitmentProcedures::ymd($entity->get('applications_until'));
        if ($from !== '' && $until !== '' && $until < $from) {
            $errors['applications_until'] = 'O fim das candidaturas tem de ser depois do início.';
        }
        $this->_upload = Uploads::fromForm($this->_contentForm, 'document', RecruitmentFiles::FILE_TYPES, 1, (int)Configure::read('Recruitment.maxFileBytes'));
        if ($this->_upload->error() !== null) {
            $errors['document'] = (string)$this->_upload->error();
        } elseif ($this->_upload->count() > 0) {
            if (!isset(RecruitmentFiles::KINDS[(string)$entity->get('document_kind')])) {
                $errors['document_kind'] = 'Escolha o tipo de documento.';
            }
            if (RecruitmentProcedures::ymd($entity->get('document_on')) === '') {
                $errors['document_on'] = 'Escreva o dia em que o documento foi publicado.';
            }
        }

        return $errors;
    }

/**
 * The slug of a new procedure, the checkbox as 0/1, the empty texts as null
 * and the document's fields out of the row.
 *
 * @param \Nata\ORM\Entity $entity Procedure.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $title = trim((string)$entity->get('document_title'));
        $this->_document = [
            'kind' => (string)$entity->get('document_kind'),
            'title' => $title === '' ? null : $title,
            'on' => RecruitmentProcedures::ymd($entity->get('document_on')),
        ];
        foreach (self::DOCUMENT_FIELDS as $field) {
            $entity->unsetProperty($field);
        }
        $entity->set('title', trim((string)$entity->get('title')));
        $entity->set('positions', (int)$entity->get('positions'));
        $published = $entity->get('published');
        $entity->set('published', (int)(is_array($published) ? in_array('1', array_map('strval', $published), true) : (string)$published === '1'));
        foreach (['reference', 'bep_code', 'summary', 'stage_note'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        if (empty($entity->get('id')) || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $entity->get('id') ? (int)$entity->get('id') : null));
        }
    }

/**
 * Stores the document sent, if any.
 *
 * @param \Nata\ORM\Entity $entity Procedure.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        if ($this->_upload === null || $this->_upload->count() === 0 || $this->_document === null) {
            return;
        }
        $table = TableRegistry::get('Recruitment.RecruitmentFiles');
        foreach ($this->_upload->store(RecruitmentFiles::FILE_CATEGORY) as $file) {
            $table->save([
                'procedure_id' => (int)$entity->id,
                'kind' => $this->_document['kind'],
                'title' => $this->_document['title'],
                'published_on' => $this->_document['on'],
                'file_id' => (int)$file->id,
            ]);
        }
    }

}
