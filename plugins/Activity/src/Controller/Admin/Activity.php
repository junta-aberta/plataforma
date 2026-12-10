<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Activity\Controller\Admin;

use Activity\Model\Table\ActivityEntries;
use Activity\Service\ActivityFacebook;
use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesImage;
use App\Core\Auth\Roles;
use App\Core\Calendar\BusinessDays;
use App\Core\Social\FacebookPage;
use MethodNotAllowedException;
use Nata\Form\Form;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Activity of the junta: management (/gestao/atividade). Each piece of work
 * has its category, day, place, a short text and an optional photo
 * (ManagesImage: with its description or marked as decorative).
 *
 * With the freguesia's Facebook page connected, the executivo and the
 * administrador da junta can mark "Publicar também no Facebook": the entry is
 * posted when it is on the site (ActivityFacebook), at the save or, for a later
 * day, by the job activity.facebook; "Tentar de novo" (facebook()) after a
 * failure.
 */
class Activity extends App {

    use ManagesContent;
    use ManagesImage;

/**
 * What the large use of an image is, for the warning of the image field.
 *
 * @var string
 */
    private const LARGE_USE = 'a página do trabalho e a partilha nas redes sociais';

/**
 * The stored "Publicar também no Facebook", before the form changed it.
 *
 * @var int
 */
    private int $_storedFacebookShare = 0;

/**
 * What the save did on Facebook, added to the saved message (or '').
 *
 * @var string
 */
    private string $_facebookNote = '';

/**
 * List of the work registered, the latest first.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * Register a piece of work.
 *
 * @return mixed
 */
    public function add() {
        $this->_setImageVars(null, self::LARGE_USE);

        return $this->_contentEdit(null);
    }

/**
 * Edit a piece of work.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->_setImageVars($this->_contentRow(TableRegistry::get('Activity.ActivityEntries'), (int)$id), self::LARGE_USE);

        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a piece of work and its photo (confirmation, then POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        return $this->_contentDelete((int)$id);
    }

/**
 * Posts on the Facebook page an entry that is on the site and was not posted
 * (POST, the editor's "Tentar de novo" or "Publicar agora no Facebook").
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws MethodNotAllowedException Not a POST.
 */
    public function facebook($id = null) {
        $entity = $this->_contentRow(TableRegistry::get('Activity.ActivityEntries'), (int)$id);
        $editUrl = '/gestao/atividade/' . (int)$id . '/editar';
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão da página do trabalho.');
        }
        if ($this->_facebookPage() === null) {
            $this->_putFlash('Só o executivo ou o administrador da junta publica no Facebook, com a página da freguesia ligada.');

            return $this->_redirectTo($editUrl);
        }
        $entity->set(['facebook_share' => 1, 'facebook_error' => null]);
        if (!ActivityFacebook::isDue($entity)) {
            $this->_putFlash('Este trabalho não está no site, ou já foi publicado no Facebook.');

            return $this->_redirectTo($editUrl);
        }
        $this->_putFlash(ActivityFacebook::publish($entity) ? 'Trabalho publicado no Facebook.' : 'Não foi publicado no Facebook: veja o motivo abaixo.');

        return $this->_redirectTo($editUrl);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Activity.ActivityEntries',
            'form' => 'Activity.ActivityEntry/Main',
            'url' => '/gestao/atividade',
            'order' => ['ActivityEntries.done_on' => 'DESC', 'ActivityEntries.id' => 'DESC'],
            'titles' => [
                'index' => 'Atividade da junta',
                'add' => 'Registar trabalho',
                'edit' => 'Editar trabalho',
                'delete' => 'Apagar trabalho',
            ],
            'messages' => [
                'saved' => 'Trabalho guardado.',
                'deleted' => 'Trabalho apagado.',
                'notFound' => 'Trabalho não encontrado.',
            ],
            'defaults' => ['category' => 'works', 'done_on' => BusinessDays::today(), 'published' => 1],
        ];
    }

/**
 * The point of interest of the photo as the form's value.
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _beforeContentForm(Entity $entity): void {
        $this->_imageForm($entity);
        $this->_storedFacebookShare = (int)(bool)$entity->get('facebook_share');
    }

/**
 * The box of the photo says when a new one replaces the current one.
 *
 * @param \Nata\Form\Form $form Form.
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _contentFormReady(Form $form, Entity $entity): void {
        $this->_imageFormReady($form, $entity->isNew() ? null : $entity);
        $facebookPage = $this->_facebookPage();
        if ($facebookPage !== null) {
            $form->elements()->get('facebook_share')->description(sprintf('Na página «%s», quando o trabalho estiver no site.', $facebookPage->page_name));
        }
        $this->set([
            'flash' => $this->_takeFlash(),
            'facebook_page' => $facebookPage,
            'can_publish' => $this->_canPublish(),
            'is_on_site' => !$entity->isNew() && ActivityFacebook::isOnSite($entity),
        ]);
    }

/**
 * The category is of the list; the photo, when one is sent or kept, is
 * acceptable and described (or decorative).
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = $this->_imageErrors($entity, $this->_contentForm);
        if (!isset(ActivityEntries::CATEGORIES[(string)$entity->get('category')])) {
            $errors['category'] = 'Escolha a categoria.';
        }

        return $errors;
    }

/**
 * Cleans the fields and stores the photo.
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('title', trim((string)$entity->get('title')));
        $entity->set('place', trim((string)$entity->get('place')) ?: null);
        $entity->set('body', trim((string)$entity->get('body')) ?: null);
        $published = $entity->get('published');
        $entity->set('published', (int)(is_array($published) ? in_array('1', array_map('strval', $published), true) : (bool)$published));
        // Only who publishes, with a connected page, decides (the box is shown);
        // once posted, or after a failure, the choice stays.
        if ($this->_facebookPage() === null || (string)$entity->get('facebook_post_id') !== '' || (string)$entity->get('facebook_error') !== '') {
            $entity->set('facebook_share', $this->_storedFacebookShare);
        } else {
            $share = $entity->get('facebook_share');
            $entity->set('facebook_share', (int)(is_array($share) ? in_array('1', array_map('strval', $share), true) : (bool)$share));
        }
        $this->_imageBeforeSave($entity, 'activity');
    }

/**
 * Deletes the photo a new one replaced (or that was removed).
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        $this->_imageAfterSave();
        if ($this->_facebookPage() !== null && ActivityFacebook::isDue($entity)) {
            $this->_facebookNote = ActivityFacebook::publish($entity) ? ' Também foi publicado no Facebook.' : ' Não foi publicado no Facebook: veja o motivo no trabalho.';
        }
    }

/**
 * The saved message says what the save did on Facebook.
 *
 * @param string $message Message.
 * @return void
 */
    protected function _putFlash(string $message): void {
        parent::_putFlash($message . $this->_facebookNote);
        $this->_facebookNote = '';
    }

/**
 * The freguesia's Facebook page, when the account publishes and the page is
 * usable (null otherwise).
 *
 * @return \Nata\ORM\Entity|null
 */
    private function _facebookPage(): ?Entity {
        return $this->_canPublish() && FacebookPage::usable() ? FacebookPage::current() : null;
    }

/**
 * Whether the account publishes on Facebook: the executivo and the
 * administrador da junta.
 *
 * @return bool
 */
    private function _canPublish(): bool {
        $user = $this->getAuthUser();

        return $user !== null && array_intersect([Roles::EXECUTIVO, Roles::JUNTA_ADMIN], Roles::forUser((int)$user->id)) !== [];
    }

/**
 * Deletes the photo of a deleted piece of work.
 *
 * @param \Nata\ORM\Entity $entity Piece of work.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_imageAfterDelete($entity);
    }

}
