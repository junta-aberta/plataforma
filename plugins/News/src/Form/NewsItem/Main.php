<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace News\Form\NewsItem;

use App\Core\Files\FileStorage;
use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;
use Nata\ORM\TableRegistry;

/**
 * Create and edit a news item (management area), laid out as the editor of a
 * CMS: the title, the formatted text (element 'editor') and the summary; the
 * box "Publicar" (when: now or scheduled for a day and an hour, in Lisbon
 * time; the visibility), the featured image (its point of interest, its
 * description or "decorativa", replace and remove) and the options (shown
 * large on the home page, category).
 *
 * What the save does (draft, publish, send for review) comes from the button,
 * not from a field: each submit button has its own formaction
 * (?acao=rascunho|publicar|rever), and "Pré-visualizar" opens the preview in
 * another tab (formtarget). The form is AJAX: nata.form.js (NataPHP >= 3.1.4)
 * sends it to the formaction of the button pressed, and lets the browser send
 * the one with a formtarget. The image is an upload field (without JavaScript
 * its file input goes with the form), checked by the controller with
 * App\Controller\Admin\Traits\ManagesImage.
 */
class Main extends App {

    use ImageFieldsTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);

        $this->elements()->loadAll([
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Título',
                'description' => '',
                'maxLength' => 200,
                'required' => true,
                'attrs' => ['class' => 'admin-title-field'],
            ],
            [
                'type' => 'editor',
                'name' => 'body',
                'label' => 'Texto',
                'description' => '',
                'toolbar' => [
                    'headings' => [2 => 'Título', 3 => 'Subtítulo'],
                    'buttons' => ['bold', 'italic', '|', 'link', 'bullet', 'ordered', 'blockquote', '|', 'image'],
                ],
                // Images inside the text: in the tenant's public folder (kept by RichText::clean()).
                'image' => [
                    'store' => FileStorage::textImagesStore(),
                    'accept' => ['jpg', 'jpeg', 'png', 'webp'],
                    'maxSize' => '8MB',
                    'max' => 20,
                ],
            ],
            [
                'type' => 'textarea',
                'name' => 'summary',
                'label' => 'Resumo',
                'description' => 'Aparece nas listas de notícias e quando a notícia é partilhada.',
                'maxLength' => 200,
                'rows' => 3,
                'widget' => 'textarea_counter',
            ],
            [
                'type' => 'radio',
                'name' => 'when',
                'label' => 'Data de publicação',
                // A choice that always has a value: never "(opcional)".
                'label.optional' => false,
                'options' => ['now' => 'Publicar agora', 'schedule' => 'Agendar'],
                'required' => false,
            ],
            [
                'type' => 'date',
                'name' => 'publish_date',
                'label' => 'Dia',
                'description' => '',
                'prepend' => false,
            ],
            [
                'type' => 'time',
                'name' => 'publish_time',
                'label' => 'Hora',
                'description' => '',
                'prepend' => false,
            ],
            [
                'type' => 'radio',
                'name' => 'visibility',
                'label' => 'Visibilidade',
                // A choice that always has a value: never "(opcional)".
                'label.optional' => false,
                'options' => ['public' => 'Pública', 'private' => 'Só com a ligação'],
                'required' => false,
            ],
            $this->fieldImageFile(),
            [
                'type' => 'textarea',
                'name' => 'image_alt',
                'label' => 'Descrição da imagem (obrigatória)',
                'description' => 'Diga o que a imagem mostra a quem não a vê.',
                'maxLength' => 255,
                'rows' => 3,
            ],
            [
                'type' => 'checkbox',
                'name' => 'image_decorative',
                'label' => '',
                'options' => [1 => 'É uma imagem decorativa e não precisa de descrição'],
                'multiple' => false,
                'required' => false,
            ],
            [
                // Drawn over the preview of the image (template focus_point).
                'type' => 'radio',
                'name' => 'image_focus',
                'label' => 'Ponto de interesse da imagem',
                'options' => ImageFieldsTrait::$imageFocusOptions,
                'required' => false,
                'layout' => 'focus_point',
            ],
            [
                'type' => 'checkbox',
                'name' => 'remove_image',
                'label' => '',
                'options' => [1 => 'Remover'],
                'multiple' => false,
                'required' => false,
                'layout' => 'toggle_button',
            ],
            [
                'type' => 'checkbox',
                'name' => 'featured',
                'label' => '',
                'description' => 'Aparece em grande no topo dos destaques.',
                'options' => [1 => 'Destacar na página inicial'],
                'multiple' => false,
                'required' => false,
                'layout' => 'checkbox_described',
            ],
            [
                // Shown only with a connected Facebook page, to who publishes;
                // the controller sets the description (the page's name).
                'type' => 'checkbox',
                'name' => 'facebook_share',
                'label' => '',
                'description' => '',
                'options' => [1 => 'Publicar também no Facebook'],
                'multiple' => false,
                'required' => false,
                'layout' => 'checkbox_described',
            ],
            [
                'type' => 'select',
                'name' => 'category_id',
                'label' => 'Categoria',
                'description' => '',
                'options' => ['' => 'Sem categoria'] + TableRegistry::get('News.NewsCategories')->options(),
                'required' => false,
            ],
        ]);
    }

}
