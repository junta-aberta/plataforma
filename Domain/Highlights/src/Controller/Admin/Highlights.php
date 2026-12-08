<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Highlights\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesImage;
use MethodNotAllowedException;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Highlights of the home page: management (/gestao/destaques). Each one may
 * have an image (ManagesImage: optional, with its description or marked as
 * decorative and its point of interest) and its place in the order (buttons
 * "Subir" and "Descer"); one at a time may be "destacado em grande".
 */
class Highlights extends App {

    use ManagesContent;
    use ManagesImage;

/**
 * What the large use of an image is, for the warning of the image field.
 *
 * @var string
 */
    private const LARGE_USE = 'o destaque em grande';

/**
 * List of the highlights, in their order.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New highlight (at the end of the order).
 *
 * @return mixed
 */
    public function add() {
        $this->_setImageVars(null, self::LARGE_USE);

        return $this->_contentEdit(null);
    }

/**
 * Edit a highlight.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->_setImageVars($this->_contentRow(TableRegistry::get('Highlights.Highlights'), (int)$id), self::LARGE_USE);

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a highlight and its image (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * Move a highlight up or down (POST with CSRF, buttons of the list).
 *
 * @param string|null $id Id.
 * @param string|null $direction 'subir' or 'descer'.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function move($id = null, $direction = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use os botões da lista.');
        }
        $table = TableRegistry::get('Highlights.Highlights');
        $highlight = $this->_contentRow($table, (int)$id);
        $table->move((int)$highlight->id, $direction === 'subir' ? -1 : 1);

        return $this->_redirectTo('/gestao/destaques');
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Highlights.Highlights',
            'form' => 'Highlights.Highlight/Main',
            'url' => '/gestao/destaques',
            'order' => ['Highlights.position' => 'ASC', 'Highlights.id' => 'ASC'],
            'titles' => [
                'index' => 'Destaques',
                'add' => 'Novo destaque',
                'edit' => 'Editar destaque',
                'delete' => 'Apagar destaque',
            ],
            'messages' => [
                'saved' => 'Destaque guardado.',
                'deleted' => 'Destaque apagado.',
                'notFound' => 'Destaque não encontrado.',
            ],
            'defaults' => ['published' => 1],
        ];
    }

/**
 * The point of interest of the image as the form's value.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_imageForm($entity);
    }

/**
 * The box of the image says when a new one replaces the current one.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_imageFormReady($form, $entity->isNew() ? null : $entity);
    }

/**
 * The link must be a path of the site or an http(s) address; the image, when
 * one is sent or kept, must be acceptable and described (or decorative).
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_imageErrors($entity, $this->_contentForm);
        if (!self::isValidLink(trim((string)$entity->get('link_url')))) {
            $errors['link_url'] = 'Escreva uma página do site, começada por /, ou um endereço completo começado por https://';
        }

        return $errors;
    }

/**
 * Cleans the fields, stores the image; a new highlight goes to the end.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('link_url', trim((string)$entity->get('link_url')));
        $entity->set('subtitle', trim((string)$entity->get('subtitle')) ?: null);
        $entity->set('label', trim((string)$entity->get('label')) ?: null);
        $entity->set('published', (int)(bool)$entity->get('published'));
        $entity->set('featured', (int)(bool)$entity->get('featured'));
        if (empty($entity->get('id'))) {
            $entity->set('position', $table->nextPosition());
        }
        $this->_imageBeforeSave($entity, 'highlights');
    }

/**
 * Only one highlight is "em grande": marking this one unmarks the others.
 * Deletes the image a new one replaced (or that was removed).
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        if ($entity->get('featured')) {
            TableRegistry::get('Highlights.Highlights')->unfeatureOthers((int)$entity->get('id'));
        }
        $this->_imageAfterSave();
    }

/**
 * Deletes the image of a deleted highlight.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_imageAfterDelete($entity);
    }

/**
 * Whether a link is a local path ("/agenda", never "//host") or an http(s) address.
 *
 * @param string $link Link.
 * @return bool
 */
    public static function isValidLink(string $link): bool {
        if (preg_match('#^/(?![/\\\\])\S*$#', $link) === 1) {
            return true;
        }

        return preg_match('#^https?://#i', $link) === 1 && filter_var($link, FILTER_VALIDATE_URL) !== false;
    }

}
