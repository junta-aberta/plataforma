<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Meetings\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Content\Minutes;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use App\View\Helper\Content;
use Meetings\Form\Meeting\Main;
use Meetings\Model\Table\MeetingFiles;
use Meetings\Model\Table\Meetings as MeetingsTable;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Meetings and sessions: management (/gestao/reunioes). A meeting is made
 * before it happens (date, place, agenda) and completed afterwards with its
 * documents: a new convocation or minutes replaces the previous one (whose
 * file is deleted); the other documents are added, and each one can be
 * removed.
 */
class Meetings extends App {

    use ManagesContent;

/**
 * Files sent with the form, by field (checked in _contentErrors()).
 *
 * @var array<string, \App\Core\Files\Uploads>
 */
    private array $_uploads = [];

/**
 * Minutes of the documents chosen to pass to this meeting (their id there).
 *
 * @var int|null
 */
    private ?int $_existingMinutes = null;

/**
 * Upload field => kind of document.
 *
 * @var array<string, string>
 */
    private const UPLOAD_KINDS = ['convocation' => 'convocation', 'minutes' => 'minutes', 'others' => 'other'];

/**
 * List of the meetings, the latest first, with their status and whether the
 * minutes are on the site.
 *
 * @return void
 */
    public function index(): void {
        $rows = $this->_contentIndex();
        $this->set('documents', TableRegistry::get('Meetings.MeetingFiles')->ofMeetings(array_map(fn ($row) => (int)$row->id, $rows)));
    }

/**
 * New meeting.
 *
 * @return mixed
 */
    public function add() {
        $this->set('unattached_minutes', count(Main::unattachedOptions()) > 1);

        return $this->_contentEdit(null);
    }

/**
 * Edit a meeting and its documents.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        if ($id !== null) {
            $documents = TableRegistry::get('Meetings.MeetingFiles')->ofMeetings([(int)$id]);
            $this->set('documents', $documents[(int)$id] ?? []);
        }
        $this->set('unattached_minutes', count(Main::unattachedOptions()) > 1);

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a meeting and the files of its documents (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $files = $this->request->is('post') ? TableRegistry::get('Meetings.MeetingFiles')->ofMeetings([(int)$id])[(int)$id] ?? [] : [];
        $result = $this->_contentDelete((int)$id);
        foreach ($files as $documents) {
            foreach ((array)$documents as $document) {
                FileStorage::delete($document['file']);
            }
        }

        return $result;
    }

/**
 * Removes one document of a meeting and its file (POST with CSRF, from the
 * meeting's edit page).
 *
 * @param string|null $id Row of meeting_files.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 * @throws \NotFoundException Unknown (or of another tenant).
 */
    public function deleteFile($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Remover» da página da reunião.');
        }
        $table = TableRegistry::get('Meetings.MeetingFiles');
        $row = $table->find()->where(['MeetingFiles.id' => (int)$id])->first();
        if ($row === null) {
            throw new NotFoundException('Documento não encontrado.');
        }
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$row->file_id])->first();
        $table->delete($row);
        if ($file !== null) {
            FileStorage::delete($file);
        }
        $this->_putFlash('Documento removido.');

        return $this->_redirectTo('/gestao/reunioes/' . $row->meeting_id . '/editar');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Meetings.Meetings',
            'form' => 'Meetings.Meeting/Main',
            'url' => '/gestao/reunioes',
            'order' => ['Meetings.starts_at' => 'DESC', 'Meetings.id' => 'DESC'],
            'titles' => [
                'index' => 'Reuniões e sessões',
                'add' => 'Nova reunião ou sessão',
                'edit' => 'Editar reunião ou sessão',
                'delete' => 'Apagar reunião ou sessão',
            ],
            'messages' => [
                'saved' => 'Reunião guardada.',
                'deleted' => 'Reunião apagada.',
                'notFound' => 'Reunião não encontrada.',
            ],
            'defaults' => ['orgao' => 'executivo', 'kind' => 'ordinary', 'public' => 1, 'published' => 1],
        ];
    }

/**
 * Shows the current convocation and minutes above their upload boxes.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Meeting.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        if ($entity->isNew()) {
            return;
        }
        $documents = TableRegistry::get('Meetings.MeetingFiles')->ofMeetings([(int)$entity->id])[(int)$entity->id] ?? [];
        foreach (['convocation' => 'Escolher outra convocatória', 'minutes' => 'Escolher outra ata'] as $kind => $choose) {
            $current = $documents[$kind][0]['file'] ?? null;
            if ($current !== null) {
                $form->currentUpload($kind, [
                    'name' => (string)$current->original_name,
                    'url' => '/ficheiros/' . $current->uuid,
                    'info' => strtoupper((string)pathinfo((string)$current->original_name, PATHINFO_EXTENSION)) . ', ' . Content::formatBytes((int)$current->size),
                ], $choose);
            }
        }
    }

/**
 * The orgao and the kind are of the lists; the files are acceptable; a
 * cancelled meeting says why.
 *
 * @param \Nata\ORM\Entity $entity Meeting.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!isset(MeetingsTable::ORGAOS[(string)$entity->get('orgao')])) {
            $errors['orgao'] = 'Escolha o órgão.';
        }
        if (!isset(MeetingsTable::KINDS[(string)$entity->get('kind')])) {
            $errors['kind'] = 'Escolha o tipo.';
        }
        if (self::checked($entity->get('cancelled')) && trim((string)$entity->get('cancel_reason')) === '') {
            $errors['cancel_reason'] = 'Diga porque foi cancelada ou para quando foi adiada.';
        }
        $existing = (string)$entity->get('existing_minutes');
        if ($existing !== '') {
            $hasMinutes = !$entity->isNew() && !empty(TableRegistry::get('Meetings.MeetingFiles')->ofMeetings([(int)$entity->id])[(int)$entity->id]['minutes']);
            if (!isset(Main::unattachedOptions()[(int)$existing])) {
                $errors['minutes'] = 'A ata escolhida já não está em Documentos. Escolha outra.';
            } elseif ($hasMinutes) {
                $errors['minutes'] = 'Esta reunião já tem ata. Para a substituir, remova-a primeiro.';
            }
        }
        $maxBytes = (int)Configure::read('Meetings.maxFileBytes');
        foreach (self::UPLOAD_KINDS as $field => $kind) {
            $this->_uploads[$field] = Uploads::fromForm($this->_contentForm, $field, MeetingFiles::FILE_TYPES, $field === 'others' ? (int)Configure::read('Meetings.maxOtherFiles') : 1, $maxBytes);
            if ($this->_uploads[$field]->error() !== null) {
                $errors[$field] = (string)$this->_uploads[$field]->error();
            }
        }
        if ($existing !== '' && !isset($errors['minutes']) && $this->_uploads['minutes']->count() > 0) {
            $errors['existing_minutes'] = 'Envie uma ata nova ou escolha a que está em Documentos, não as duas.';
        }

        return $errors;
    }

/**
 * The checkboxes as 0/1 and the empty texts as null.
 *
 * @param \Nata\ORM\Entity $entity Meeting.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $existing = (string)$entity->get('existing_minutes');
        $this->_existingMinutes = $existing === '' ? null : (int)$existing;
        $entity->unsetProperty('existing_minutes');
        foreach (['public', 'cancelled', 'published'] as $field) {
            $entity->set($field, (int)self::checked($entity->get($field)));
        }
        foreach (['agenda', 'notes', 'cancel_reason'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        if (!$entity->get('cancelled')) {
            $entity->set('cancel_reason', null);
        }
        $entity->set('place', trim((string)$entity->get('place')));
    }

/**
 * Stores the documents sent: a convocation or minutes replaces the previous
 * one (its file is deleted); the others are added after the existing ones.
 *
 * @param \Nata\ORM\Entity $entity Meeting.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $table = TableRegistry::get('Meetings.MeetingFiles');
        if ($this->_existingMinutes !== null) {
            // The minutes pass from the documents to this meeting: the same
            // file, never a copy (App\Core\Content\Minutes).
            $position = $table->find()->where(['MeetingFiles.meeting_id' => (int)$entity->id])->count();
            Minutes::transfer($this->_existingMinutes, function (int $fileId, string $title) use ($table, $entity, $position): void {
                $table->save(['meeting_id' => (int)$entity->id, 'kind' => 'minutes', 'file_id' => $fileId, 'position' => $position + 1, 'search_title' => $title]);
            });
        }
        foreach (self::UPLOAD_KINDS as $field => $kind) {
            $upload = $this->_uploads[$field] ?? null;
            if ($upload === null || $upload->count() === 0) {
                continue;
            }
            $replaced = $kind === 'other' ? [] : $table->find()->where(['MeetingFiles.meeting_id' => (int)$entity->id, 'MeetingFiles.kind' => $kind])->toArray();
            $position = $table->find()->where(['MeetingFiles.meeting_id' => (int)$entity->id])->count();
            foreach ($upload->store(MeetingFiles::FILE_CATEGORY) as $file) {
                $table->save(['meeting_id' => (int)$entity->id, 'kind' => $kind, 'file_id' => (int)$file->id, 'position' => ++$position]);
            }
            foreach ($replaced as $row) {
                $file = TableRegistry::get('Files.Files')->find()->where(['Files.id' => (int)$row->file_id])->first();
                $table->delete($row);
                if ($file !== null) {
                    FileStorage::delete($file);
                }
            }
        }
    }

/**
 * Whether a single checkbox came checked ("1", 1, true or ["1"]).
 *
 * @param mixed $value Value.
 * @return bool
 */
    public static function checked(mixed $value): bool {
        if (is_array($value)) {
            return in_array('1', array_map('strval', $value), true);
        }

        return (string)$value === '1' || $value === true || $value === 1;
    }

}
