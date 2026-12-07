<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Giveaways\Form\GiveawayItem;

use App\Form\App;
use Domain\Giveaways\Model\Table\GiveawayItems;

/**
 * An object offered by a resident. A plain multipart POST (it carries a
 * photo): the file input is in the template and is read by
 * App\Core\Files\Uploads.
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
                'label' => 'O que oferece',
                'description' => 'Por exemplo: cómoda de madeira com três gavetas.',
                'maxLength' => 120,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Categoria',
                'required' => true,
                'placeholder' => 'Escolha…',
                'options' => GiveawayItems::CATEGORIES,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'O estado, as medidas, se é preciso ir buscar com carro.',
                'maxLength' => 2000,
                'rows' => 5,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'place',
                'label' => 'Onde se vai buscar',
                'description' => 'Opcional. A rua ou o lugar, sem o número da porta: a morada combina-a depois com quem lhe escrever.',
                'maxLength' => 150,
            ],
        ]);
    }

}
