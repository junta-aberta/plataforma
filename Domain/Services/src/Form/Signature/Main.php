<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Form\Signature;

use App\Form\App;

/**
 * Signatory of the documents issued by the services (atestados, declarações;
 * /gestao/servicos/assinatura): name, role and the scanned signature (file
 * input in the template; plain multipart POST).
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
                'name' => 'signatory_name',
                'label' => 'Nome de quem assina',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'signatory_role',
                'label' => 'Cargo',
                'description' => 'Por omissão: O Presidente da Junta de Freguesia.',
                'maxLength' => 150,
            ],
        ]);
    }

}
