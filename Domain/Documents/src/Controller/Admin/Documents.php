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
use App\Core\Search\SearchProviders;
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
 * Tabs of the list by state: key of ?estado= => label.
 *
 * @var array<string, string>
 */
    public const STATE_TABS = [
        '' => 'Todos',
        'publicados' => 'Publicados',
        'rascunhos' => 'Rascunhos',
        'agendados' => 'Agendados',
    ];

/**
 * List of the documents (drafts, scheduled and published): tabs by state with
 * their counts, and filters by category, year of publication and title.
 *
 * @return void
 */
    public function index(): void {
        $config = $this->_contentConfig();
        $table = TableRegistry::get('Documents.Documents');
        $this->_title($config['titles']['index']);

        $categories = (array)Configure::read('Documents.categories');
        $years = $table->publishedYears();
        $state = (string)$this->request->query('estado');
        if (!isset(self::STATE_TABS[$state])) {
            $state = '';
        }
        $category = (string)$this->request->query('categoria');
        if (!isset($categories[$category])) {
            $category = '';
        }
        $year = (int)$this->request->query('ano');
        if (!in_array($year, $years, true)) {
            $year = 0;
        }
        $search = trim((string)$this->request->query('q'));
        $now = gmdate('Y-m-d H:i:s');

        // Every filter but the state: the base of the list and of the counts
        // of the tabs.
        $filtered = function () use ($table, $category, $year, $search) {
            $query = $table->find();
            if ($category !== '') {
                $query->andWhere(['Documents.category' => $category]);
            }
            if ($year !== 0) {
                $query->andWhere(['Documents.published_at >=' => sprintf('%d-01-01 00:00:00', $year), 'Documents.published_at <' => sprintf('%d-01-01 00:00:00', $year + 1)]);
            }
            $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($words !== []) {
                $query->andWhere(SearchProviders::conditions($words, ['Documents.title']));
            }

            return $query;
        };
        $stateConditions = [
            '' => [],
            'publicados' => ['Documents.published_at <=' => $now],
            'rascunhos' => ['Documents.published_at IS' => null],
            'agendados' => ['Documents.published_at >' => $now],
        ];

        $otherFilters = array_filter(['categoria' => $category, 'ano' => $year ?: '', 'q' => $search]);
        $tabs = [];
        foreach (self::STATE_TABS as $key => $label) {
            $tabQuery = http_build_query(array_filter(['estado' => $key]) + $otherFilters);
            $tabs[] = [
                'label' => $label,
                'url' => $config['url'] . ($tabQuery === '' ? '' : '?' . $tabQuery),
                'count' => $filtered()->andWhere($stateConditions[$key])->count(),
                'current' => $key === $state,
            ];
        }

        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $rows = $this->paginate($filtered()->andWhere($stateConditions[$state])->order($config['order']))->toArray();
        $pagination = $this->_pagination($table->alias());
        $pagination['query'] = http_build_query(array_filter(['estado' => $state]) + $otherFilters);

        $this->set([
            'rows' => $rows,
            'files' => $table->filesOf($rows),
            'pagination' => $pagination,
            'content_url' => $config['url'],
            'flash' => $this->_takeFlash(),
            'tabs' => $tabs,
            'state' => $state,
            'categories' => $categories,
            'category' => $category,
            'years' => $years,
            'year' => $year,
            'search' => $search,
        ]);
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
