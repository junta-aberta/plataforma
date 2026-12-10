<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin\Traits;

use App\Core\Files\FileStorage;
use App\Core\Files\Photos;
use App\Core\Files\ResponsiveImages;
use App\Core\Files\Uploads;
use App\Form\Traits\ImageFieldsTrait;
use Nata\Form\Form;
use Nata\ORM\Entity;

/**
 * The photos of a content (news, highlights, pages, events, ...): the field
 * of App\Form\Traits\UploadFieldTrait::photosField() and, optionally, the
 * point of interest of the cover (a radio 'image_focus' with the layout
 * focus_point). See App\Core\Files\Photos.
 *
 * With the ManagesContent hooks (or the controller's own flow): call
 * _photosPrepare() before $this->Form->get() (the field shows the photos the
 * record has), _photosFormReady() after it, _photosErrors() with the other
 * errors, _photosBeforeSave() before the record is saved, _photosAfterSave()
 * after, and _photosAfterDelete() when the record is deleted.
 */
trait ManagesPhotos {

/**
 * Photos sent with the form (checked in _photosErrors()).
 *
 * @var \App\Core\Files\Uploads|null
 */
    private ?Uploads $_photosUpload = null;

/**
 * Point of interest chosen for the cover ("x-y"), or null without the field.
 *
 * @var string|null
 */
    private ?string $_coverFocus = null;

/**
 * The value of the field (the photos the record has) and the point of
 * interest of its cover, before the form is built.
 *
 * @param \Nata\ORM\Entity $entity Content (new or saved).
 * @return void
 */
    protected function _photosPrepare(Entity $entity): void {
        $cover = Photos::cover($entity);
        [$focusX, $focusY] = $cover === null ? [50, 50] : Photos::focus($cover);
        $focus = self::_snapPhotoFocus($focusX) . '-' . self::_snapPhotoFocus($focusY);
        $entity->set('image_focus', isset(ImageFieldsTrait::$imageFocusOptions[$focus]) ? $focus : '50-50');
        $entity->set('photos', Photos::fieldValue($entity));
    }

/**
 * The photos of the record, for the field without JavaScript ("Retirar"),
 * the image of the point of interest, and the view's variables: the cover
 * (current_image), the warning when it is too small for the large use, and
 * the size the large use needs.
 *
 * @param \Nata\Form\Form $form Form with the photos field.
 * @param \Nata\ORM\Entity $entity Content.
 * @param string $largeUse What the large use is, for the warning (pt-PT).
 * @return void
 */
    protected function _photosFormReady(Form $form, Entity $entity, string $largeUse): void {
        $form->currentPhotos('photos', Photos::of($entity), (string)($entity->get('title') ?: $entity->get('name')));
        $cover = Photos::cover($entity);
        if ($form->elements()->has('image_focus')) {
            $form->elements()->get('image_focus')->attrs()->set('data-image', $cover === null ? '' : FileStorage::url((string)$cover->path));
        }
        $this->set([
            'current_image' => $cover?->path,
            'image_warning' => $cover === null ? null : ResponsiveImages::largeUseWarning($cover->width ? (int)$cover->width : null, $cover->height ? (int)$cover->height : null),
            'image_large_use' => $largeUse,
            'image_large_min' => ['width' => ResponsiveImages::LARGE_MIN_WIDTH, 'height' => ResponsiveImages::LARGE_MIN_HEIGHT],
            'focus_label' => mb_strtolower(ImageFieldsTrait::$imageFocusOptions[(string)$entity->get('image_focus')] ?? 'ao centro'),
        ]);
    }

/**
 * Errors of the photos: a file that is not accepted, too many photos.
 *
 * @param \Nata\ORM\Entity $entity Content (before the save).
 * @param \Nata\Form\Form $form Validated form.
 * @param int $maxFiles Maximum number of photos.
 * @return array<string, string> Field => message.
 */
    protected function _photosErrors(Entity $entity, Form $form, int $maxFiles): array {
        $this->_photosUpload = Photos::fromForm($form, 'photos', $entity, $maxFiles);
        $error = $this->_photosUpload->error();

        return $error === null ? [] : ['photos' => $error];
    }

/**
 * Takes the fields that are not columns out of the record before its save.
 *
 * @param \Nata\ORM\Entity $entity Content.
 * @return void
 */
    protected function _photosBeforeSave(Entity $entity): void {
        $focus = (string)$entity->get('image_focus');
        $this->_coverFocus = isset(ImageFieldsTrait::$imageFocusOptions[$focus]) ? $focus : null;
        $entity->unsetProperty(['photos', 'image_focus']);
    }

/**
 * Saves the photos of the saved record (removed, kept, new; the cover) and
 * the point of interest of its cover.
 *
 * @param \Nata\ORM\Entity $entity Saved content.
 * @param string $category Category of the public files (e.g. 'news').
 * @return void
 */
    protected function _photosAfterSave(Entity $entity, string $category): void {
        if ($this->_photosUpload === null) {
            return;
        }
        Photos::save($entity, $this->_photosUpload, 'photos', $category);
        $cover = Photos::cover($entity);
        if ($cover !== null && $this->_coverFocus !== null) {
            [$focusX, $focusY] = array_map('intval', explode('-', $this->_coverFocus));
            Photos::setFocus($cover, $focusX, $focusY);
        }
    }

/**
 * Deletes the photos of a deleted record, with their copies.
 *
 * @param \Nata\ORM\Entity $entity Deleted content.
 * @return void
 */
    protected function _photosAfterDelete(Entity $entity): void {
        Photos::deleteAll($entity);
    }

/**
 * A point of interest to the nearest of the radio buttons (0, 50 or 100).
 *
 * @param int $percent Percent.
 * @return int
 */
    private static function _snapPhotoFocus(int $percent): int {
        return $percent < 25 ? 0 : ($percent > 75 ? 100 : 50);
    }

}
