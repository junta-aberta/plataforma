<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Traits;

use App\Core\Files\ResponsiveImages;
use App\Core\Files\Uploads;

/**
 * Fields of a public image sent with a form (the cover photo of a freguesia):
 * the file (an upload field), its description, the "decorative" mark, the point
 * of interest of the crops and, for an image that exists, "retirar". Laid out
 * by the template (Admin/shared/_image_field.tpl) and checked by the
 * controller (App\Controller\Admin\Traits\ManagesImage). The form is a plain
 * POST that allows files (the file input without JavaScript).
 * The photos of a content (news, highlights, ...) are fieldsPhotos().
 */
trait ImageFieldsTrait {

    use UploadFieldTrait;

/**
 * Points of interest: "x-y" (percent from the left and from the top) => label.
 *
 * @var array<string, string>
 */
    public static array $imageFocusOptions = [
        '0-0' => 'Em cima, à esquerda',
        '50-0' => 'Em cima, ao centro',
        '100-0' => 'Em cima, à direita',
        '0-50' => 'Ao meio, à esquerda',
        '50-50' => 'Ao centro',
        '100-50' => 'Ao meio, à direita',
        '0-100' => 'Em baixo, à esquerda',
        '50-100' => 'Em baixo, ao centro',
        '100-100' => 'Em baixo, à direita',
    ];

/**
 * The fields of the photos of a content (App\Core\Files\Photos, checked by
 * App\Controller\Admin\Traits\ManagesPhotos): the photos and the point of
 * interest of the cover, drawn over its preview (layout focus_point; template
 * Admin/shared/_photos_field.tpl).
 *
 * @param int $maxFiles Maximum number of photos (1: only the cover).
 * @param string $label Label of the photos field.
 * @return array<int, array> Element configs.
 */
    protected function fieldsPhotos(int $maxFiles, string $label = 'Fotografias'): array {
        return [
            $this->photosField($maxFiles, $label),
            [
                'type' => 'radio',
                'name' => 'image_focus',
                'label' => 'Ponto de interesse da capa',
                'options' => self::$imageFocusOptions,
                'required' => false,
                'layout' => 'focus_point',
            ],
        ];
    }

/**
 * The fields of the image.
 *
 * @return array<int, array> Element configs.
 */
    protected function fieldsImage(): array {
        return [
            $this->fieldImageFile(),
            [
                'type' => 'text',
                'name' => 'image_alt',
                'label' => 'Descrição da imagem',
                'description' => 'O que a imagem mostra, para quem não a vê (por exemplo «Passeio novo da Rua da Igreja, com as árvores plantadas»). Obrigatória, a não ser que a imagem seja decorativa.',
                'maxLength' => 255,
            ],
            [
                'type' => 'checkbox',
                'name' => 'image_decorative',
                'label' => 'Imagem decorativa',
                'options' => [1 => 'A imagem é só decorativa: não mostra nada que o texto não diga'],
                'multiple' => false,
                'required' => false,
            ],
            [
                // The legend and its help are in the template (Admin/shared/_image_field.tpl).
                'type' => 'radio',
                'name' => 'image_focus',
                'label' => '',
                'options' => self::$imageFocusOptions,
                'required' => false,
            ],
            [
                'type' => 'checkbox',
                'name' => 'remove_image',
                'label' => 'Retirar a imagem',
                'options' => [1 => 'Retirar a imagem atual'],
                'multiple' => false,
                'required' => false,
            ],
        ];
    }


/**
 * The file of the image (upload field 'image').
 *
 * @return array Element config.
 */
    protected function fieldImageFile(): array {
        return $this->uploadField('image', 'Ficheiro da imagem (opcional)', Uploads::IMAGES, ResponsiveImages::MAX_UPLOAD_BYTES, 1, [
            'choose' => 'Escolher imagem',
            'icon' => 'image',
        ]);
    }

/**
 * Says, in the box of the file, that a new image replaces the current one.
 * Called by the controller (ManagesImage::_imageFormReady()).
 *
 * @return void
 */
    public function imageExists(): void {
        $element = $this->elements()->get('image');
        $element->widgetOptions(['choose' => 'Escolher outra imagem'] + (array)$element->widgetOptions());
    }

}
