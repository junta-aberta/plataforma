<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Highlights\Form\Highlight;

use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;

/**
 * Create and edit a highlight (management area). A plain multipart POST: the
 * image (optional) is a file input in the template, checked by the controller
 * with App\Controller\Admin\Traits\ManagesImage.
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
        $this->ajax(false);
        $this->allowFiles(true);

        $this->elements()->loadAll(array_merge([
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Título',
                'description' => 'Curto: é o que se lê primeiro, na página inicial.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'label',
                'label' => 'Etiqueta',
                'description' => 'Opcional. Uma ou duas palavras por cima do título, por exemplo «Obras» ou «Festas · 13 de dezembro».',
                'maxLength' => 60,
            ],
            [
                'type' => 'text',
                'name' => 'subtitle',
                'label' => 'Texto',
                'description' => 'Opcional. Uma frase.',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'link_url',
                'label' => 'Ligação',
                'description' => 'Uma página do site (por exemplo /agenda ou /noticias/feira-de-natal) ou um endereço completo começado por https://',
                'maxLength' => 500,
                'required' => true,
                'attrs' => ['spellcheck' => 'false', 'inputmode' => 'url'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível na página inicial'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'featured',
                'label' => 'Destacar em grande',
                'description' => 'Só um destaque de cada vez: marcar este tira a marca ao outro. Aparece em grande, no topo dos destaques: com a fotografia, se ela tiver tamanho e proporção suficientes; senão, só com o texto.',
                'options' => [1 => 'Destacar em grande'],
                'multiple' => false,
                'required' => false,
            ],
        ], $this->fieldsImage()));
    }

}
