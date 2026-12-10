<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin\Traits;

use App\View\Helper\Content;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * List, create, edit and delete of a content table in the management area,
 * shared by the management controllers of the modules (news, notices,
 * events, pages). The controller describes its content in _contentConfig() and
 * its actions call _contentIndex(), _contentEdit() and _contentDelete().
 *
 * Rows are loaded only through the tenant-scoped table: an id of another tenant
 * gives 404. The forms work with and without JavaScript (FormRendering); a
 * delete needs a POST with the CSRF token (confirmation page first).
 */
trait ManagesContent {

/**
 * Form of the create or edit page being handled, for the hooks (e.g. the
 * upload fields, read with Uploads::fromForm()).
 *
 * @var \Nata\Form\Form|null
 */
    protected ?Form $_contentForm = null;

/**
 * Description of the content:
 * - `table`: table (e.g. 'News.NewsItems');
 * - `form`: form of the create and edit pages (e.g. 'News.NewsItem/Main');
 * - `url`: path of the list in the management area (e.g. '/gestao/noticias');
 * - `order`: order of the list;
 * - `titles`: ['index' => …, 'add' => …, 'edit' => …, 'delete' => …];
 * - `messages`: ['saved' => …, 'deleted' => …, 'notFound' => …];
 * - `defaults` (optional): values of a new row (e.g. ['published' => 1]);
 * - `contain` (optional): associations of the list (e.g. [Photos::ASSOCIATION], the covers).
 *
 * @return array
 */
    abstract protected function _contentConfig(): array;

/**
 * Called before the form gets the row (e.g. to decode a JSON column into the
 * values of a multiple checkbox). Does nothing by default.
 *
 * @param \Nata\ORM\Entity $entity Row (new or loaded).
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {}

/**
 * Called once the form has the row, before it is validated (e.g. to show the
 * file the row already has: currentUpload()). Does nothing by default.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Row (new or loaded).
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {}

/**
 * Where a successful save goes: the list by default.
 *
 * @param \Nata\ORM\Entity $entity Saved row.
 * @return string Path.
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return $this->_contentConfig()['url'];
    }

/**
 * Called before saving a row (e.g. to set its slug). Does nothing by default.
 *
 * @param \Nata\ORM\Entity $entity Row with the form's data.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {}

/**
 * Errors that depend on several fields (e.g. an end before the start), checked
 * after the form's own validation. None by default.
 *
 * @param \Nata\ORM\Entity $entity Row with the form's data.
 * @return array<string, string> Field => message (pt-PT).
 */
    protected function _contentErrors(Entity $entity): array {
        return [];
    }

/**
 * Hook after a successful save (e.g. delete the file a new one replaced).
 *
 * @param \Nata\ORM\Entity $entity Saved row.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
    }

/**
 * Hook after a delete (e.g. delete the row's file).
 *
 * @param \Nata\ORM\Entity $entity Deleted row.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
    }

/**
 * Paginated list (20 per page).
 *
 * @return array<int, \Nata\ORM\Entity> Rows of the page (also in the view as `rows`).
 */
    protected function _contentIndex(): array {
        $config = $this->_contentConfig();
        $table = TableRegistry::get($config['table']);
        $this->_title($config['titles']['index']);
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $query = $table->find()->order($config['order']);
        if (!empty($config['contain'])) {
            $query->contain($config['contain']);
        }
        $rows = $this->paginate($query)->toArray();
        $this->set([
            'rows' => $rows,
            'pagination' => $this->_pagination($table->alias()),
            'content_url' => $config['url'],
            'flash' => $this->_takeFlash(),
        ]);

        return $rows;
    }

/**
 * Create (without an id) or edit page; on a valid submission, saves and goes
 * back to the list.
 *
 * @param int|null $id Row to edit (null: a new one).
 * @return mixed
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    protected function _contentEdit(?int $id) {
        $config = $this->_contentConfig();
        $table = TableRegistry::get($config['table']);
        $entity = $id === null ? $table->newEntity((array)($config['defaults'] ?? [])) : $this->_contentRow($table, $id);

        $this->_title($id === null ? $config['titles']['add'] : $config['titles']['edit']);
        $this->set(['entity' => $entity, 'content_url' => $config['url']]);
        $this->viewBuilder()->template('edit');

        $this->_beforeContentForm($entity);
        $form = $this->Form->get($config['form'], ['data' => $entity]);
        $this->_contentForm = $form;
        $this->_contentFormReady($form, $entity);
        if (!$form->isValid()) {
            return null;
        }
        $errors = $this->_contentErrors($entity);
        foreach ($errors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($errors !== []) {
            return null;
        }

        $this->_beforeContentSave($entity, $table);
        if (!$table->save($entity)) {
            $form->formError('Não foi possível guardar. Tente novamente.');

            return null;
        }
        $this->_afterContentSave($entity);
        $this->_putFlash($config['messages']['saved']);

        return $this->_redirectTo($this->_afterContentSaveUrl($entity));
    }

/**
 * Delete: GET shows the confirmation, POST (with the CSRF token) deletes.
 *
 * @param int $id Row.
 * @return mixed
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    protected function _contentDelete(int $id) {
        $config = $this->_contentConfig();
        $table = TableRegistry::get($config['table']);
        $entity = $this->_contentRow($table, $id);

        if (!$this->request->is('post')) {
            $this->_title($config['titles']['delete']);
            $this->set(['entity' => $entity, 'content_url' => $config['url']]);

            return null;
        }

        $table->delete($entity);
        $this->_afterContentDelete($entity);
        $this->_putFlash($config['messages']['deleted']);

        return $this->_redirectTo($config['url']);
    }

/**
 * Error of an end before its start (both optional), or null.
 *
 * @param mixed $start Start (UTC).
 * @param mixed $end End (UTC).
 * @return string|null
 */
    protected function _endBeforeStartError(mixed $start, mixed $end): ?string {
        $startDate = Content::toDisplayTimezone($start);
        $endDate = Content::toDisplayTimezone($end);
        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            return 'O fim tem de ser depois do início.';
        }

        return null;
    }

/**
 * A row of the current tenant.
 *
 * @param \Nata\ORM\Table $table Table.
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    protected function _contentRow(Table $table, int $id): Entity {
        $entity = $table->find()->andWhere([$table->alias() . '.id' => $id])->first();
        if ($entity === null) {
            throw new NotFoundException($this->_contentConfig()['messages']['notFound']);
        }

        return $entity;
    }

}
