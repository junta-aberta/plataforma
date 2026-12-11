<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Highlights\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesPhotos;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Highlights of the home page: management (/gestao/destaques). Each one may
 * have a photo (ManagesPhotos: optional, with its description and its point
 * of interest) and its place in the order (buttons
 * "Subir" and "Descer"); one at a time may be "destacado em grande". An
 * optional end takes it off the site by itself; the ones published for more
 * than Highlights.reviewDays without an end are marked, with "Terminar" and
 * "Manter".
 */
class Highlights extends App {

    use ManagesContent;
    use ManagesPhotos;

/**
 * What the large use of the photo is, for the warning of the photo field.
 *
 * @var string
 */
    private const LARGE_USE = 'o destaque em grande';
/**
 * List of the highlights, in their order, with the ones to review (published
 * for more than Highlights.reviewDays without an end) marked.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
        $toReview = [];
        foreach (TableRegistry::get('Highlights.Highlights')->find('toReview')->select(['Highlights.id'])->hydrate(false)->toArray() as $row) {
            $toReview[(int)$row['id']] = true;
        }
        $this->set(['to_review' => $toReview, 'review_days' => (int)Configure::read('Highlights.reviewDays')]);
    }

/**
 * Ends a highlight now (POST with CSRF, button of the list): it leaves the
 * site and stays in the list as ended.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function end($id = null) {
        $highlight = $this->_postedHighlight($id);
        TableRegistry::get('Highlights.Highlights')->end((int)$highlight->id);
        $this->_putFlash(sprintf('O destaque «%s» terminou e saiu do site.', $highlight->title));

        return $this->_redirectTo('/gestao/destaques');
    }

/**
 * Keeps a highlight without an end (POST with CSRF, button of the list): the
 * review comes back after Highlights.reviewDays.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Outside POST.
 */
    public function keep($id = null) {
        $highlight = $this->_postedHighlight($id);
        TableRegistry::get('Highlights.Highlights')->keep((int)$highlight->id);
        $this->_putFlash(sprintf('O destaque «%s» continua no site. Volta a ser lembrado daqui a %d dias.', $highlight->title, (int)Configure::read('Highlights.reviewDays')));

        return $this->_redirectTo('/gestao/destaques');
    }

/**
 * The highlight of a button of the list (POST only).
 *
 * @param string|null $id Id.
 * @return \Nata\ORM\Entity
 * @throws \MethodNotAllowedException Outside POST.
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    private function _postedHighlight($id): Entity {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use os botões da lista.');
        }

        return $this->_contentRow(TableRegistry::get('Highlights.Highlights'), (int)$id);
    }

/**
 * New highlight (at the end of the order).
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a highlight.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a highlight and its photo (confirmation, then POST).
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
 * The photo and the point of interest of its cover as the form's values.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_photosPrepare($entity);
    }

/**
 * The photo field without JavaScript, and the warning about the photo's size.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_photosFormReady($form, $entity, self::LARGE_USE);
    }

/**
 * The link must be a path of the site or an http(s) address; the photo, when
 * one is sent, must be acceptable.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_photosErrors($entity, $this->_contentForm, 1);
        if (!self::isValidLink(trim((string)$entity->get('link_url')))) {
            $errors['link_url'] = 'Escreva uma página do site, começada por /, ou um endereço completo começado por https://';
        }

        return $errors;
    }

/**
 * Cleans the fields; a new highlight goes to the end.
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
        $this->_photosBeforeSave($entity);
    }

/**
 * Only one highlight is "em grande": marking this one unmarks the others.
 * Saves the photo (new, replaced or removed).
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        if ($entity->get('featured')) {
            TableRegistry::get('Highlights.Highlights')->unfeatureOthers((int)$entity->get('id'));
        }
        $this->_photosAfterSave($entity, 'highlights');
    }

/**
 * Deletes the photo of a deleted highlight.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_photosAfterDelete($entity);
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
