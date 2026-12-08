<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Requests\Form\ContactRequest;

use App\Form\App;
use Nata\Core\Configure;

/**
 * The public contact form (/contacto): question, suggestion or complaint.
 */
class Send extends App {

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
                'name' => 'type',
                'label' => 'Assunto',
                'required' => true,
                'options' => (array)Configure::read('Requests.types'),
            ],
            [
                'type' => 'text',
                'name' => 'subject',
                'label' => 'Título',
                'description' => 'Em poucas palavras.',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'message',
                'label' => 'Mensagem',
                'maxLength' => 5000,
                'rows' => 8,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'O seu nome',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'O seu email',
                'description' => 'Enviamos-lhe um link para confirmar a mensagem e receber a resposta.',
                'required' => true,
                'attrs' => ['autocomplete' => 'email', 'inputmode' => 'email', 'spellcheck' => 'false'],
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'description' => 'Opcional. Se preferir que lhe liguem.',
                'maxLength' => 30,
                'attrs' => ['autocomplete' => 'tel', 'inputmode' => 'tel'],
            ],
        ]);
    }

}
