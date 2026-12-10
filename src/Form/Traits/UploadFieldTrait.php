<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Traits;

use App\Core\Files\FileStorage;
use App\Core\Files\Photos;
use App\Core\Files\ResponsiveImages;
use App\Core\Files\Uploads;

/**
 * A file field of a form: the NataPHP upload element, which sends each file
 * as soon as it is chosen (or dropped) to the tenant's uploads store
 * (FileStorage::uploadsStore()) and posts where it is when the form is saved.
 * The controller reads it with App\Core\Files\Uploads::fromForm() and stores
 * it as a file of the tenant.
 *
 * The theme's widget/upload.tpl draws it as the dashed box ("Escolher ficheiro") and
 * adds, for a browser without JavaScript, a plain file input of the same name:
 * the form must allow files (allowFiles(true)). It stays an AJAX form: with
 * JavaScript only the data of the uploaded files goes with it.
 * The element is never 'required' (without JavaScript its value is empty):
 * the controller says when a file is missing.
 */
trait UploadFieldTrait {

/**
 * Config of the photos field of a content (App\Core\Files\Photos): the core's
 * upload element with several images, "Capa" (featured: the cover), the order
 * by dragging and the description of each photo (editMetadata), all posted by
 * the element. Without JavaScript, the plain file input adds photos after
 * the others and each saved photo has a "Retirar" box (widget/upload.tpl).
 *
 * @param int $maxFiles Maximum number of photos.
 * @param string $label Label.
 * @param string $name Field name.
 * @return array Element config.
 */
    protected function photosField(int $maxFiles, string $label = 'Fotografias', string $name = 'photos'): array {
        $maxBytes = ResponsiveImages::MAX_UPLOAD_BYTES;
        $single = $maxFiles === 1;
        $config = $this->uploadField($name, $label, Uploads::IMAGES, $maxBytes, $maxFiles, [
            'choose' => $single ? 'Escolher fotografia' : 'Escolher fotografias',
            'icon' => 'image',
            'hint' => $single
                ? sprintf('%s, até %d MB.', Uploads::typeList(Uploads::IMAGES), intdiv($maxBytes, 1024 * 1024))
                : sprintf('%s, até %d MB cada, no máximo %d. A marcada como capa aparece nas listas e na partilha; as outras, numa galeria na página.', Uploads::typeList(Uploads::IMAGES), intdiv($maxBytes, 1024 * 1024), $maxFiles),
        ]);

        return [
            // Photos are the point of the field, and each one asks for its description: never "(opcional)".
            'label.optional' => false,
            // With one photo there is nothing to choose nor to order: it is the cover.
            'featured' => $single ? 0 : 1,
            'draggable' => !$single,
            'editMetadata' => [
                ['key' => 'description', 'label' => 'Descrição (o que a fotografia mostra, para quem não a vê)', 'type' => 'text'],
            ],
        ] + $config + ['widgetOptions' => []];
    }

/**
 * Config of an upload element.
 *
 * @param string $name Field name (also the plain file input's, with []).
 * @param string $label Label.
 * @param array<string, string> $types Accepted types, MIME type => extension (Uploads::IMAGES, ...).
 * @param int $maxBytes Maximum size of each file.
 * @param int $maxFiles Maximum number of files.
 * @param array $options 'choose' (text of the box, default "Escolher ficheiro"),
 *   'icon' ("document" or "image"), 'required' (the marker: a file is needed),
 *   'hint' (types and size, default from $types and $maxBytes).
 * @return array Element config.
 */
    protected function uploadField(string $name, string $label, array $types, int $maxBytes, int $maxFiles = 1, array $options = []): array {
        $options += [
            'choose' => $maxFiles > 1 ? 'Escolher ficheiros' : 'Escolher ficheiro',
            'icon' => 'document',
            'required' => false,
            'hint' => null,
        ];
        $hint = $options['hint'] ?? sprintf('%s, até %d MB%s.', Uploads::typeList($types), intdiv($maxBytes, 1024 * 1024), $maxFiles > 1 ? sprintf(' cada (no máximo %d)', $maxFiles) : '');
        $extensions = array_values($types);
        if (in_array('jpg', $extensions, true)) {
            $extensions[] = 'jpeg';
        }

        return [
            'type' => 'upload',
            'name' => $name,
            'label' => $label,
            'required' => false,
            'store' => FileStorage::uploadsStore(),
            'accept' => array_values(array_unique($extensions)),
            'maxSize' => $maxBytes,
            'max' => $maxFiles,
            'multiple' => $maxFiles > 1,
            'importToRepositoryOnSubmittion' => false,
            'showRequired' => $options['required'],
            'widgetOptions' => [
                'choose' => $options['choose'],
                'icon' => $options['icon'],
                'hint' => $hint,
                'fallbackAccept' => Uploads::acceptAttribute($types),
            ],
        ];
    }

/**
 * The photos a record already has, for the field without JavaScript: the
 * <noscript> of widget/upload.tpl shows each with its description, "Capa"
 * and "Retirar", and says the form was sent without JavaScript
 * (App\Core\Files\Photos::save()).
 * With JavaScript the element shows them itself (its value). Called by the
 * controller before the form is shown.
 *
 * @param string $field Name of the upload element.
 * @param array<int, \Nata\ORM\Entity> $photos Photos of the record, in order (Photos::of()).
 * @param string $title Title of the content (the text alternative of a photo without a description).
 * @return void
 */
    public function currentPhotos(string $field, array $photos, string $title): void {
        $list = [];
        foreach (array_values($photos) as $index => $photo) {
            $list[] = [
                'id' => (int)$photo->id,
                'url' => FileStorage::url(ResponsiveImages::pathFor((string)$photo->path, $photo->width ? (int)$photo->width : null, 320)),
                'alt' => Photos::alt($photo, $title, $index + 1),
                'cover' => (bool)$photo->featured,
                'description' => (string)$photo->description,
            ];
        }
        $element = $this->elements()->get($field);
        $element->widgetOptions([
            'photos' => $list,
            'withoutJsInput' => sprintf('%s[%s]', Photos::WITHOUT_JS_INPUT, $field),
            'removeInput' => sprintf('%s[%s][]', Photos::REMOVE_INPUT, $field),
            'descriptionInput' => sprintf('%s[%s]', Photos::DESCRIPTION_INPUT, $field),
            'coverInput' => sprintf('%s[%s]', Photos::COVER_INPUT, $field),
            'single' => $element->max() == 1,
        ] + (array)$element->widgetOptions());
    }

/**
 * Shows the file the record already has above the box (a link, or a preview
 * for an image); choosing another replaces it, so the field is no longer
 * marked as required. Called by the controller before the form is shown.
 *
 * @param string $field Name of the upload element.
 * @param array $current 'name', 'url' and 'info' ("PDF, 1,2 MB") of a file, or
 *   'image' (path relative to public/ or a URL) and 'alt' of an image; without a name or an image: none.
 * @param string|null $chooseOther Text of the box (default "Escolher outro ficheiro").
 * @return void
 */
    public function currentUpload(string $field, array $current, ?string $chooseOther = null): void {
        $current = array_filter($current, fn ($value) => (string)$value !== '');
        if (!isset($current['name']) && !isset($current['image'])) {
            return;
        }
        $element = $this->elements()->get($field);
        $element->showRequired(false);
        $widgetOptions = ['choose' => $chooseOther ?? 'Escolher outro ficheiro'] + (array)$element->widgetOptions();
        if (isset($current['image']) && !str_starts_with($current['image'], '/') && !str_starts_with($current['image'], 'http')) {
            $current['image'] = FileStorage::url($current['image']);
        }
        foreach (['name', 'url', 'info', 'image', 'alt'] as $key) {
            $widgetOptions['current' . ucfirst($key)] = (string)($current[$key] ?? '');
        }
        $element->widgetOptions($widgetOptions);
    }
}
