<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Highlights\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Files\FileStorage;
use App\Core\Files\Uploads;
use MethodNotAllowedException;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Highlights of the home page: management (/gestao/destaques). Each one has an
 * image (required when created, replaceable; the old one is deleted) and its
 * place in the order (buttons "Subir" and "Descer").
 */
class Highlights extends App {

    use ManagesContent;

/**
 * Types of the images (public files: never SVG).
 *
 * @var array<string, string>
 */
    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/**
 * Maximum size of an image.
 *
 * @var int
 */
    public const IMAGE_MAX_BYTES = 5 * 1024 * 1024;

/**
 * Image sent with the form (checked in _contentErrors()).
 *
 * @var \App\Core\Files\Uploads|null
 */
    private ?Uploads $_upload = null;

/**
 * Image replaced on save (deleted after the save).
 *
 * @var string|null
 */
    private ?string $_replacedImage = null;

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
        $this->_setImageVars(null);

        return $this->_contentEdit(null);
    }

/**
 * Edit a highlight.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        $this->_setImageVars($this->_contentRow(TableRegistry::get('Highlights.Highlights'), (int)$id));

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
 * The link must be a path of the site or an http(s) address; the image must
 * be acceptable, and a new highlight must have one.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $errors = [];
        if (!self::isValidLink(trim((string)$entity->get('link_url')))) {
            $errors['link_url'] = 'Escreva uma página do site, começada por /, ou um endereço completo começado por https://';
        }
        $this->_upload = new Uploads('image', self::IMAGE_TYPES, 1, self::IMAGE_MAX_BYTES);
        $imageError = $this->_upload->error();
        if ($imageError === null && $this->_upload->count() === 0 && (string)$entity->get('image_path') === '') {
            $imageError = 'Escolha a imagem do destaque.';
        }
        if ($imageError !== null) {
            $this->set('image_error', $imageError);
            $errors['form_error'] = 'Veja o problema na imagem.';
        }

        return $errors;
    }

/**
 * Stores the new image, if one was sent; a new highlight goes to the end.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('link_url', trim((string)$entity->get('link_url')));
        $entity->set('subtitle', trim((string)$entity->get('subtitle')) ?: null);
        $entity->set('published', (int)(bool)$entity->get('published'));
        if (empty($entity->get('id'))) {
            $entity->set('position', $table->nextPosition());
        }
        if ($this->_upload !== null && $this->_upload->count() > 0) {
            $this->_replacedImage = (string)$entity->get('image_path') ?: null;
            $entity->set('image_path', (string)$this->_upload->storePublic('highlights')[0]->path);
        }
    }

/**
 * Deletes the image a new one replaced.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _afterContentSave(Entity $entity): void {
        if ($this->_replacedImage !== null) {
            $this->_deleteImage($this->_replacedImage);
        }
    }

/**
 * Deletes the image of a deleted highlight.
 *
 * @param \Nata\ORM\Entity $entity Highlight.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_deleteImage((string)$entity->get('image_path'));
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

/**
 * Variables of the image input.
 *
 * @param \Nata\ORM\Entity|null $highlight Highlight being edited.
 * @return void
 */
    private function _setImageVars(?Entity $highlight): void {
        $this->set([
            'current_image' => $highlight === null ? null : (string)$highlight->image_path,
            'image_error' => null,
            'image_accept' => Uploads::acceptAttribute(self::IMAGE_TYPES),
        ]);
    }

/**
 * Deletes a public image of the tenant, if it exists.
 *
 * @param string $path Path relative to public/.
 * @return void
 */
    private function _deleteImage(string $path): void {
        if ($path === '') {
            return;
        }
        $file = TableRegistry::get('Files.Files')->find()->where(['Files.path' => $path, 'Files.is_public' => 1])->first();
        if ($file !== null) {
            FileStorage::delete($file);
        }
    }

}
