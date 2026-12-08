<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Giveaways\Form\GiveawayItem;

use App\Core\Files\Uploads;
use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Domain\Giveaways\Model\Table\GiveawayItems;
use Nata\Core\Configure;

/**
 * An object offered by a resident, with an optional photo (an upload field;
 * without JavaScript, a multipart POST with its file input), read by
 * App\Core\Files\Uploads.
 */
class Main extends App {

    use UploadFieldTrait;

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
                'options' => ['' => 'Escolha…'] + GiveawayItems::CATEGORIES,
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
            $this->uploadField('photo', 'Fotografia', Uploads::IMAGES, (int)Configure::read('Giveaways.maxPhotoBytes'), 1, [
                'choose' => 'Escolher fotografia',
                'icon' => 'image',
                'hint' => sprintf('Opcional. Uma fotografia do objeto (%s, até %d MB). Evite que se vejam pessoas ou a sua casa por fora.', Uploads::typeList(Uploads::IMAGES), intdiv((int)Configure::read('Giveaways.maxPhotoBytes'), 1024 * 1024)),
            ]),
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
