<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Whistleblowing\Form\Report;

use App\Form\App;
use Whistleblowing\Service\Reports;

/**
 * The junta's follow-up of a report: the state, the measures and the result
 * (both told to whoever reported) and the legal hold.
 */
class Update extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            [
                'type' => 'select',
                'name' => 'status',
                'label' => 'Estado',
                'options' => Reports::STATUSES,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'measures',
                'label' => 'Medidas previstas ou adotadas',
                'tooltip' => 'Com a fundamentação. Comunicadas a quem denunciou no prazo máximo de três meses desde a receção (Lei n.º 93/2021, artigo 11.º, n.º 3).',
                'maxLength' => 10000,
                'rows' => 5,
                'required' => false,
            ],
            [
                'type' => 'textarea',
                'name' => 'result',
                'label' => 'Resultado da análise',
                'tooltip' => 'Obrigatório para concluir ou arquivar (no arquivamento, o fundamento). Quem denunciou pode pedi-lo até 15 dias depois da conclusão (artigo 11.º, n.º 4); fica à vista na página de acompanhamento.',
                'maxLength' => 10000,
                'rows' => 5,
                'required' => false,
            ],
            [
                'type' => 'checkbox',
                'name' => 'legal_hold',
                'label' => 'Conservação',
                'tooltip' => 'As denúncias concluídas são apagadas cinco anos depois. Marque enquanto houver um processo judicial ou administrativo sobre ela (artigo 20.º).',
                'options' => [1 => 'Há um processo pendente: não apagar'],
            ],
        ]);
    }

}
