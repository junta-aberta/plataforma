<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Form\MarketApplication;

use App\Form\App;
use Domain\Markets\Model\Table\Markets;

/**
 * A vendor's application to a market (public page of the market).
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
                'type' => 'text',
                'name' => 'name',
                'label' => 'Nome',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
            [
                'type' => 'text',
                'name' => 'business_name',
                'label' => 'Nome comercial',
                'description' => 'Opcional. Como aparece na banca.',
                'maxLength' => 150,
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => 'Recebe um link para confirmar a candidatura e acompanhá-la.',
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
                'type' => 'fiscalId',
                'name' => 'tax_number',
                'label' => 'NIF',
                'description' => 'Opcional. A junta pode pedi-lo para emitir o recibo da taxa.',
                'country' => 'pt',
                'template' => 'text',
                'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => '11'],
            ],
            [
                'type' => 'select',
                'name' => 'product',
                'label' => 'O que vende',
                'required' => true,
                'placeholder' => 'Escolha…',
                'options' => Markets::PRODUCTS,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'O que vai vender, de onde vem e o espaço de que precisa.',
                'maxLength' => 2000,
                'rows' => 4,
                'required' => true,
            ],
        ]);
    }

}
