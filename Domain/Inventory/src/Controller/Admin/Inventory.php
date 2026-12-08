<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Inventory\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesImage;
use App\Core\Calendar\BusinessDays;
use App\Core\Content\Sequence;
use App\Core\Mail\TenantMail;
use App\Core\Search\SearchProviders;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use DateTimeImmutable;
use DateTimeZone;
use Domain\Inventory\Model\Table\InventoryEvents;
use Domain\Inventory\Model\Table\InventoryItems;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Inventory and registry of the freguesia's assets (/gestao/inventario): the
 * list with filters and the maintenance due soon, each asset with its photo,
 * history and QR label, and the export for the accounting software. Only the
 * operational side: no valuation nor depreciation.
 */
class Inventory extends App {

    use ManagesContent;
    use ManagesImage;

/**
 * Columns of the export (CSV), in order: column => header.
 *
 * @var array<string, string>
 */
    private const EXPORT_COLUMNS = [
        'number' => 'N.º',
        'legacy_code' => 'Código anterior',
        'name' => 'Designação',
        'category' => 'Categoria',
        'status' => 'Estado',
        'location' => 'Localização',
        'responsible' => 'Responsável',
        'brand_model' => 'Marca e modelo',
        'serial_number' => 'N.º de série ou matrícula',
        'acquired_on' => 'Data de aquisição',
        'supplier' => 'Fornecedor',
        'acquisition_value' => 'Valor de aquisição',
        'written_off_on' => 'Data do abate',
        'write_off_reason' => 'Motivo do abate',
    ];

/**
 * The assets, with filters (?categoria=, ?estado=ativos|abatidos|todos,
 * ?q=), and the maintenance and inspections due soon.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Inventário');
        $table = TableRegistry::get('Inventory.InventoryItems');
        [$query, $filters] = $this->_filtered();
        $query->order(['InventoryItems.number' => 'ASC']);
        $this->paginate = ['limit' => 50, 'maxLimit' => 50, 'whitelist' => ['page']];
        $items = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('InventoryItems');
        $pagination['query'] = http_build_query(array_filter(['categoria' => $filters['category'], 'estado' => $filters['state'] === 'ativos' ? null : $filters['state'], 'q' => $filters['words']]));

        $activeIds = [];
        foreach ($table->find()->select(['InventoryItems.id'])->where(['InventoryItems.status !=' => 'written_off'])->toArray() as $row) {
            $activeIds[] = (int)$row->id;
        }
        $until = (new DateTimeImmutable(BusinessDays::today(), new DateTimeZone('UTC')))->modify(sprintf('+%d days', (int)Configure::read('Inventory.dueNoticeDays')))->format('Y-m-d');
        $due = TableRegistry::get('Inventory.InventoryEvents')->dueUntil($until, $activeIds);
        $dueRows = [];
        if ($due !== []) {
            $dueItems = [];
            foreach ($table->find()->where(['InventoryItems.id IN' => array_keys($due)])->toArray() as $item) {
                $dueItems[(int)$item->id] = $item;
            }
            foreach ($due as $itemId => $event) {
                if (isset($dueItems[$itemId])) {
                    $dueRows[] = ['item' => $dueItems[$itemId], 'event' => $event, 'late' => InventoryEvents::ymd($event->next_due_on) < BusinessDays::today()];
                }
            }
        }

        $this->set([
            'items' => $items,
            'filters' => $filters,
            'categories' => InventoryItems::CATEGORIES,
            'due' => $dueRows,
            'today' => BusinessDays::today(),
            'export_query' => http_build_query(array_filter(['categoria' => $filters['category'], 'estado' => $filters['state'] === 'ativos' ? null : $filters['state'], 'q' => $filters['words']])),
            'pagination' => $pagination,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * New asset.
 *
 * @return mixed
 */
    public function add() {
        $this->_setImageVars(null, 'aparecer em grande');

        return $this->_contentEdit(null);
    }

/**
 * Edit an asset.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->_setImageVars($this->_contentRow(TableRegistry::get('Inventory.InventoryItems'), (int)$id), 'aparecer em grande');

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete an asset registered by mistake (an asset that left the freguesia is
 * written off, not deleted), with its history and photo.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * An asset: its data, photo and history.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $item = $this->_contentRow(TableRegistry::get('Inventory.InventoryItems'), (int)$id);
        $this->_title(sprintf('N.º %s: %s', $item->reference(), $item->name));
        $this->set([
            'item' => $item,
            'events' => TableRegistry::get('Inventory.InventoryEvents')->ofItem((int)$item->id),
            'today' => BusinessDays::today(),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Printable label of an asset, with the QR code of its page.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function label($id = null): void {
        $item = $this->_contentRow(TableRegistry::get('Inventory.InventoryItems'), (int)$id);
        $this->_title('Etiqueta n.º ' . $item->reference());
        $url = TenantMail::url('/gestao/inventario/' . $item->id);
        $this->set([
            'item' => $item,
            'qr_code' => (string)(new QRCode(new QROptions([
                'outputBase64' => true,
                'addQuietzone' => true,
            ])))->render($url),
            'item_url' => $url,
        ]);
    }

/**
 * The inventory map (the filtered list) as CSV, for the accounting software
 * and the accounts (UTF-8 with BOM, separated by semicolons, as Excel in
 * Portuguese opens it).
 *
 * @return \Nata\Http\Response
 */
    public function export() {
        [$query] = $this->_filtered();
        $rows = [array_values(self::EXPORT_COLUMNS)];
        foreach ($query->order(['InventoryItems.number' => 'ASC'])->toArray() as $item) {
            $row = [];
            foreach (array_keys(self::EXPORT_COLUMNS) as $column) {
                $value = $item->get($column);
                if ($column === 'category') {
                    $value = $item->categoryLabel();
                } elseif ($column === 'status') {
                    $value = $item->statusLabel();
                } elseif (in_array($column, ['acquired_on', 'written_off_on'], true)) {
                    $value = $value === null ? '' : InventoryEvents::ymd($value);
                } elseif ($column === 'acquisition_value') {
                    $value = $value === null ? '' : number_format((float)$value, 2, ',', '');
                }
                $row[] = (string)$value;
            }
            $rows[] = $row;
        }
        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, $row, ';', '"', '');
        }
        rewind($stream);
        $csv = "\u{FEFF}" . stream_get_contents($stream);
        fclose($stream);

        $this->autoRender = false;
        $this->response->type('csv');
        $this->response->header([
            'Content-Disposition' => sprintf('attachment; filename="inventario-%s.csv"', BusinessDays::today()),
            'Cache-Control' => 'private, no-store',
        ]);
        $this->response->body($csv);

        return $this->response;
    }

/**
 * New record of the history of an asset.
 *
 * @param string|null $itemId Asset.
 * @return mixed
 */
    public function addEvent($itemId = null) {
        $item = $this->_contentRow(TableRegistry::get('Inventory.InventoryItems'), (int)$itemId);

        return $this->_editEvent($item, TableRegistry::get('Inventory.InventoryEvents')->newEntity(['kind' => 'maintenance', 'happened_on' => BusinessDays::today()]));
    }

/**
 * Edit a record of the history.
 *
 * @param string|null $id Record.
 * @return mixed
 */
    public function editEvent($id = null) {
        $event = $this->_event((int)$id);

        return $this->_editEvent($this->_contentRow(TableRegistry::get('Inventory.InventoryItems'), (int)$event->item_id), $event);
    }

/**
 * Delete a record of the history.
 *
 * @param string|null $id Record.
 * @return mixed
 */
    public function deleteEvent($id = null) {
        $event = $this->_event((int)$id);
        $itemUrl = '/gestao/inventario/' . $event->item_id;
        if (!$this->request->is('post')) {
            $this->_title('Apagar registo');
            $this->set(['event' => $event, 'content_url' => $itemUrl]);
            $this->viewBuilder()->template('delete_event');

            return null;
        }
        TableRegistry::get('Inventory.InventoryEvents')->delete($event);
        $this->_putFlash('Registo apagado.');

        return $this->_redirectTo($itemUrl);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Inventory.InventoryItems',
            'form' => 'Inventory.InventoryItem/Main',
            'url' => '/gestao/inventario',
            'order' => ['InventoryItems.number' => 'ASC'],
            'titles' => [
                'index' => 'Inventário',
                'add' => 'Novo bem',
                'edit' => 'Editar bem',
                'delete' => 'Apagar bem',
            ],
            'messages' => [
                'saved' => 'Bem guardado.',
                'deleted' => 'Bem apagado.',
                'notFound' => 'Bem não encontrado.',
            ],
            'defaults' => ['status' => 'in_use'],
        ];
    }

/**
 * The image fields (ManagesImage).
 *
 * @param \Nata\ORM\Entity $entity Asset.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_imageForm($entity);
    }

/**
 * The box of the image says when a new one replaces the current one.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Asset.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_imageFormReady($form, $entity->isNew() ? null : $entity);
    }

/**
 * Category, value and write-off, besides the image.
 *
 * @param \Nata\ORM\Entity $entity Asset.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_imageErrors($entity, $this->_contentForm);
        if (!isset(InventoryItems::CATEGORIES[(string)$entity->get('category')])) {
            $errors['category'] = 'Escolha a categoria.';
        }
        if (!isset(InventoryItems::STATUSES[(string)$entity->get('status')])) {
            $errors['status'] = 'Escolha o estado.';
        }
        $value = str_replace([' ', '€'], '', trim((string)$entity->get('acquisition_value')));
        if ($value !== '' && !preg_match('/^\d{1,10}([.,]\d{1,2})?$/', $value)) {
            $errors['acquisition_value'] = 'Escreva o valor em euros, por exemplo 1250,00.';
        }
        $writtenOff = (string)$entity->get('status') === 'written_off';
        if ($writtenOff && $this->_ymd($entity->get('written_off_on')) === null) {
            $errors['written_off_on'] = 'Indique a data do abate.';
        }
        if (!$writtenOff && $this->_ymd($entity->get('written_off_on')) !== null) {
            $errors['status'] = 'Um bem com data de abate tem o estado «Abatido».';
        }

        return $errors;
    }

/**
 * The number of a new asset, empty values as null, the value as a decimal,
 * the image.
 *
 * @param \Nata\ORM\Entity $entity Asset.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if ($entity->isNew()) {
            $entity->set('number', Sequence::next($table, 'number'));
        }
        foreach (['legacy_code', 'description', 'brand_model', 'serial_number', 'location', 'responsible', 'supplier', 'write_off_reason', 'notes'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        foreach (['acquired_on', 'written_off_on'] as $field) {
            $entity->set($field, $this->_ymd($entity->get($field)));
        }
        $value = str_replace([' ', '€', ','], ['', '', '.'], trim((string)$entity->get('acquisition_value')));
        $entity->set('acquisition_value', $value === '' ? null : number_format((float)$value, 2, '.', ''));
        $this->_imageBeforeSave($entity, 'inventory');
    }

/**
 * After saving: the replaced image goes.
 *
 * @param \Nata\ORM\Entity $entity Asset.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_imageAfterSave();
    }

/**
 * After saving, the page of the asset.
 *
 * @param \Nata\ORM\Entity $entity Asset.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return '/gestao/inventario/' . $entity->id;
    }

/**
 * After deleting: the image goes (the history goes with the row).
 *
 * @param \Nata\ORM\Entity $entity Asset.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_imageAfterDelete($entity);
    }

/**
 * The query of the list and of the export, with the filters of the URL.
 *
 * @return array{0: \Nata\ORM\Query, 1: array{category: string, state: string, words: string}}
 */
    private function _filtered(): array {
        $category = (string)$this->request->query('categoria');
        $state = (string)$this->request->query('estado');
        $words = trim((string)$this->request->query('q'));
        $query = TableRegistry::get('Inventory.InventoryItems')->find();
        if (isset(InventoryItems::CATEGORIES[$category])) {
            $query->andWhere(['InventoryItems.category' => $category]);
        } else {
            $category = '';
        }
        if ($state === 'abatidos') {
            $query->andWhere(['InventoryItems.status' => 'written_off']);
        } elseif ($state !== 'todos') {
            $state = 'ativos';
            $query->andWhere(['InventoryItems.status !=' => 'written_off']);
        }
        $searchWords = SearchProviders::words($words);
        if ($searchWords !== []) {
            $query->andWhere(SearchProviders::conditions($searchWords, ['InventoryItems.name', 'InventoryItems.location', 'InventoryItems.responsible', 'InventoryItems.legacy_code', 'InventoryItems.serial_number', 'InventoryItems.brand_model']));
        }

        return [$query, ['category' => $category, 'state' => $state, 'words' => $words]];
    }

/**
 * Form of a record of the history.
 *
 * @param \Nata\ORM\Entity $item Asset.
 * @param \Nata\ORM\Entity $event Record (new or loaded).
 * @return \Nata\Http\Response|null
 */
    private function _editEvent(Entity $item, Entity $event) {
        $heading = $event->isNew() ? 'Novo registo' : 'Editar registo';
        $this->_title($heading . ': ' . $item->name);
        $this->set(['heading' => $heading, 'item' => $item]);
        $this->viewBuilder()->template('event');
        $form = $this->Form->get('Inventory.InventoryEvent/Main', ['data' => $event]);
        if (!$form->isValid()) {
            return null;
        }
        if (!isset(InventoryEvents::KINDS[(string)$event->get('kind')])) {
            $form->fieldError('kind', 'Escolha o tipo.');

            return null;
        }
        $happened = $this->_ymd($event->get('happened_on'));
        $next = $this->_ymd($event->get('next_due_on'));
        if ($next !== null && $happened !== null && $next <= $happened) {
            $form->fieldError('next_due_on', 'A próxima tem de ser depois desta.');

            return null;
        }
        $doneBy = trim((string)$event->get('done_by'));
        $event->set([
            'item_id' => (int)$item->id,
            'happened_on' => $happened,
            'next_due_on' => $next,
            'description' => trim((string)$event->get('description')),
            'done_by' => $doneBy === '' ? null : $doneBy,
        ]);
        TableRegistry::get('Inventory.InventoryEvents')->save($event);
        $this->_putFlash('Registo guardado.');

        return $this->_redirectTo('/gestao/inventario/' . $item->id);
    }

/**
 * A record of the history of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing.
 */
    private function _event(int $id): Entity {
        $event = TableRegistry::get('Inventory.InventoryEvents')->find()->where(['InventoryEvents.id' => $id])->first();
        if ($event === null) {
            throw new NotFoundException('Registo não encontrado.');
        }

        return $event;
    }

/**
 * A date value as Y-m-d, or null when empty.
 *
 * @param mixed $value Date.
 * @return string|null
 */
    private function _ymd(mixed $value): ?string {
        $value = InventoryEvents::ymd($value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

}
