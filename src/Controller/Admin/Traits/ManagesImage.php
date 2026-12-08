<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin\Traits;

use App\Core\Files\ResponsiveImages;
use App\Core\Files\Uploads;
use App\Form\Traits\ImageFieldsTrait;
use Nata\Form\Form;
use Nata\ORM\Entity;

/**
 * The optional public image of a content row (news, highlights), with the
 * ManagesContent hooks: call _imageForm() in _beforeContentForm(),
 * _imageErrors() in _contentErrors(), _imageBeforeSave() in
 * _beforeContentSave(), _imageAfterSave() in _afterContentSave() and
 * _imageAfterDelete() in _afterContentDelete(); and _setImageVars() and
 * _imageFormReady() before showing the form (template
 * Admin/shared/_image_field.tpl). The file is the upload field 'image' of
 * App\Form\Traits\ImageFieldsTrait.
 *
 * The row has the columns image_path, image_alt, image_decorative,
 * image_focus_x, image_focus_y, image_width and image_height. The image is
 * stored with its copies in several widths (ResponsiveImages); a replaced or
 * removed one is deleted with its copies after the save.
 */
trait ManagesImage {

/**
 * Image sent with the form (checked in _imageErrors()).
 *
 * @var \App\Core\Files\Uploads|null
 */
    private ?Uploads $_imageUpload = null;

/**
 * Image replaced or removed on save (deleted after the save).
 *
 * @var string|null
 */
    private ?string $_replacedImage = null;

/**
 * The point of interest of the row as the value of the form's radio buttons.
 *
 * @param \Nata\ORM\Entity $entity Row.
 * @return void
 */
    protected function _imageForm(Entity $entity): void {
        $focus = self::_snapFocus((int)($entity->get('image_focus_x') ?? 50)) . '-' . self::_snapFocus((int)($entity->get('image_focus_y') ?? 50));
        $entity->set('image_focus', isset(ImageFieldsTrait::$imageFocusOptions[$focus]) ? $focus : '50-50');
    }

/**
 * Says in the box of the file that a new image replaces the current one.
 *
 * @param \Nata\Form\Form $form Form (with App\Form\Traits\ImageFieldsTrait).
 * @param \Nata\ORM\Entity|null $row Row being edited (null: a new one).
 * @return void
 */
    protected function _imageFormReady(Form $form, ?Entity $row): void {
        if ($row !== null && (string)$row->get('image_path') !== '') {
            $form->imageExists();
        }
    }

/**
 * Errors of the image: an unacceptable file, and an image (new or kept)
 * without a description that is not marked as decorative.
 *
 * @param \Nata\ORM\Entity $entity Row with the form's data.
 * @param \Nata\Form\Form $form Form (the upload field 'image').
 * @return array<string, string> Field => message.
 */
    protected function _imageErrors(Entity $entity, Form $form): array {
        $this->_imageUpload = Uploads::fromForm($form, 'image', Uploads::IMAGES, 1, ResponsiveImages::MAX_UPLOAD_BYTES);
        $error = $this->_imageUpload->error();
        if ($error !== null) {
            return ['image' => $error];
        }
        $hasImage = $this->_imageUpload->count() > 0 || ((string)$entity->get('image_path') !== '' && !$entity->get('remove_image'));
        if ($hasImage && !$entity->get('image_decorative') && trim((string)$entity->get('image_alt')) === '') {
            return ['image_alt' => 'Descreva a imagem ou marque-a como decorativa.'];
        }

        return [];
    }

/**
 * Stores the new image (with its copies and its size), or removes the current
 * one when asked; the description, the "decorative" mark and the point of
 * interest go to their columns.
 *
 * @param \Nata\ORM\Entity $entity Row.
 * @param string $category Category of the public files (e.g. 'news').
 * @return void
 */
    protected function _imageBeforeSave(Entity $entity, string $category): void {
        $remove = (bool)$entity->get('remove_image');
        [$focusX, $focusY] = array_map('intval', explode('-', (string)($entity->get('image_focus') ?: '50-50')) + [1 => 50]);
        $entity->unsetProperty(['remove_image', 'image_focus']);
        $entity->set('image_focus_x', max(0, min(100, $focusX)));
        $entity->set('image_focus_y', max(0, min(100, $focusY)));
        $entity->set('image_decorative', (int)(bool)$entity->get('image_decorative'));
        $entity->set('image_alt', $entity->get('image_decorative') ? null : (trim((string)$entity->get('image_alt')) ?: null));

        $currentImage = (string)$entity->get('image_path') ?: null;
        if ($this->_imageUpload !== null && $this->_imageUpload->count() > 0) {
            $this->_replacedImage = $currentImage;
            $path = (string)$this->_imageUpload->storePublic($category)[0]->path;
            $size = ResponsiveImages::generate($path);
            $entity->set('image_path', $path);
            $entity->set('image_width', $size['width'] ?? null);
            $entity->set('image_height', $size['height'] ?? null);
        } elseif ($remove) {
            $this->_replacedImage = $currentImage;
            foreach (['image_path', 'image_alt', 'image_width', 'image_height'] as $column) {
                $entity->set($column, null);
            }
            $entity->set('image_decorative', 0);
        }
    }

/**
 * Deletes the image a new one replaced (or that was removed), with its copies.
 *
 * @return void
 */
    protected function _imageAfterSave(): void {
        ResponsiveImages::delete($this->_replacedImage);
    }

/**
 * Deletes the image of a deleted row, with its copies.
 *
 * @param \Nata\ORM\Entity $entity Deleted row.
 * @return void
 */
    protected function _imageAfterDelete(Entity $entity): void {
        ResponsiveImages::delete($entity->get('image_path'));
    }

/**
 * Variables of the image field (Admin/shared/_image_field.tpl): the current
 * image and, when it is not good for the large use, the warning.
 *
 * @param \Nata\ORM\Entity|null $row Row being edited (null: a new one).
 * @param string $largeUse What the large use is, for the warning (pt-PT).
 * @return void
 */
    protected function _setImageVars(?Entity $row, string $largeUse): void {
        $path = $row === null ? null : ((string)$row->get('image_path') ?: null);
        $warning = $path === null ? null : ResponsiveImages::largeUseWarning(
            $row->get('image_width') ? (int)$row->get('image_width') : null,
            $row->get('image_height') ? (int)$row->get('image_height') : null
        );
        $this->set([
            'current_image' => $path,
            'image_warning' => $warning,
            'image_large_use' => $largeUse,
            'image_large_min' => ['width' => ResponsiveImages::LARGE_MIN_WIDTH, 'height' => ResponsiveImages::LARGE_MIN_HEIGHT],
        ]);
    }

/**
 * A point of interest to the nearest of the radio buttons (0, 50 or 100).
 *
 * @param int $percent Percent.
 * @return int
 */
    private static function _snapFocus(int $percent): int {
        return $percent < 25 ? 0 : ($percent > 75 ? 100 : 50);
    }

}
