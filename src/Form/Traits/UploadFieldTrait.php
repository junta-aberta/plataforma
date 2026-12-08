<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Traits;

use App\Core\Files\FileStorage;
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
            $current['image'] = '/' . $current['image'];
        }
        foreach (['name', 'url', 'info', 'image', 'alt'] as $key) {
            $widgetOptions['current' . ucfirst($key)] = (string)($current[$key] ?? '');
        }
        $element->widgetOptions($widgetOptions);
    }
}
