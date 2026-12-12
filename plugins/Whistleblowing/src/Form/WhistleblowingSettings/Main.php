<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Form\WhistleblowingSettings;

use App\Form\App;

/**
 * The settings of the reporting channel: the other ways to report (by phone,
 * in a meeting) and who handles the reports, shown on the public page.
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
            [
                'type' => 'textarea',
                'name' => 'other_ways',
                'label' => 'Outras formas de denunciar',
                'description' => 'Ex.: por telefone para o 253 000 000 (chamada não gravada) ou numa reunião presencial, marcada pelo mesmo número.',
                'tooltip' => 'A lei pede que a denúncia também possa ser feita verbalmente: por telefone ou, a pedido de quem denuncia, numa reunião presencial (Lei n.º 93/2021, artigo 10.º). Diga se as chamadas são gravadas.',
                'maxLength' => 2000,
                'rows' => 4,
                'required' => false,
            ],
            [
                'type' => 'textarea',
                'name' => 'handled_by',
                'label' => 'Quem trata as denúncias',
                'description' => 'Ex.: o serviço de apoio jurídico da junta, com independência e sem conflitos de interesses.',
                'maxLength' => 1000,
                'rows' => 3,
                'required' => false,
            ],
        ]);
    }

}
