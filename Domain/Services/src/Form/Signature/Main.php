<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Form\Signature;

use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Domain\Services\Model\Table\ServiceDocuments;

/**
 * Signatory of the documents issued by the services (atestados, declarações;
 * /gestao/servicos/assinatura): name, role and the scanned signature (an
 * upload field; a plain multipart POST without JavaScript).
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
            $this->uploadField('signature', 'Assinatura digitalizada', ServiceDocuments::SIGNATURE_TYPES, ServiceDocuments::SIGNATURE_MAX_BYTES, 1, [
                'choose' => 'Escolher assinatura',
                'icon' => 'image',
                'hint' => 'Imagem PNG ou JPG, de preferência com fundo transparente, até 2 MB.',
            ]),
        ]);
    }

}
