<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Cemetery\Form\Concession;

use App\Form\App;
use Domain\Cemetery\Model\Table\CemeteryConcessions;

/**
 * A concession of a plot (management area): kind, holder, dates and the
 * reference of the junta's records.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'kind',
                'label' => 'Concessão',
                'required' => true,
                'options' => CemeteryConcessions::KINDS,
            ],
            [
                'type' => 'text',
                'name' => 'holder_name',
                'label' => 'Titular',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'fiscalId',
                'name' => 'holder_tax_number',
                'label' => 'NIF do titular',
                'country' => 'pt',
                'template' => 'text',
                'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => '11'],
            ],
            [
                'type' => 'text',
                'name' => 'holder_address',
                'label' => 'Morada do titular',
                'maxLength' => 255,
            ],
            [
                'type' => 'text',
                'name' => 'holder_phone',
                'label' => 'Telefone do titular',
                'maxLength' => 30,
                'attrs' => ['inputmode' => 'tel'],
            ],
            [
                'type' => 'email',
                'name' => 'holder_email',
                'label' => 'Email do titular',
                'maxLength' => 254,
            ],
            [
                'type' => 'date',
                'name' => 'starts_on',
                'label' => 'Início',
                'required' => true,
                'prepend' => false,
            ],
            [
                'type' => 'date',
                'name' => 'ends_on',
                'label' => 'Fim',
                'description' => 'Só nas concessões temporárias. A gestão avisa 90 dias antes.',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'reference',
                'label' => 'Referência',
                'description' => 'Alvará, recibo ou deliberação. Por exemplo: Alvará n.º 12/2019.',
                'maxLength' => 150,
            ],
            [
                'type' => 'textarea',
                'name' => 'notes',
                'label' => 'Notas',
                'maxLength' => 2000,
                'rows' => 3,
            ],
        ]);
    }

}
