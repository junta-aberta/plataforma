<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Allotments\Form\AllotmentApplication;

use App\Core\Streets\StreetList;
use App\Form\App;
use Nata\ORM\TableRegistry;

/**
 * A resident's application to a community garden (public page /hortas).
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $gardens = TableRegistry::get('Allotments.AllotmentGardens')->names(true);
        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'garden_id',
                'label' => 'Horta',
                'required' => true,
                'placeholder' => count($gardens) === 1 ? null : 'Escolha…',
                'options' => $gardens,
            ],
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => 'Recebe um link para confirmar a candidatura e ver o seu lugar na lista de espera.',
                'maxLength' => 254,
                'required' => true,
                'attrs' => ['autocomplete' => 'email', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 30,
                'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel'],
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'description' => 'A junta pode dar prioridade a quem mora na freguesia.',
                'maxLength' => 255,
                'required' => true,
                'attrs' => ['autocomplete' => 'street-address'] + StreetList::inputAttributes(),
            ],
            [
                'type' => 'textarea',
                'name' => 'motivation',
                'label' => 'Mensagem',
                'description' => 'Opcional. Por exemplo: se já cultivou, se precisa de um talhão perto da entrada.',
                'maxLength' => 2000,
                'rows' => 4,
            ],
        ]);
    }

}
