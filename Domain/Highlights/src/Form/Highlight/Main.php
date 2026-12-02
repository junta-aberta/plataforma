<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Highlights\Form\Highlight;

use App\Form\App;

/**
 * Create and edit a highlight (management area). A plain multipart POST: the
 * image is a file input in the template.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->ajax(false);
        $this->allowFiles(true);

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Título',
                'description' => 'Curto: aparece sobre a imagem, na página inicial.',
                'maxLength' => 150,
                'required' => true,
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
        ]);
    }

}
