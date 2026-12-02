<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Tenant;

use App\Form\App;

/**
 * Identity and contacts of the tenant, edited by its junta admin
 * (/gestao/freguesia). The slug, the domain, the concelho and the distrito
 * belong to the platform. A plain multipart POST: the coat of arms is a file
 * input in the template.
 */
class Settings extends App {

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
                'name' => 'name',
                'label' => 'Nome',
                'description' => 'Como aparece no site, nos emails e nos atestados. Por exemplo: Freguesia de Vale Exemplo.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'description' => 'Recebe os avisos de ocorrências e de pedidos; as respostas aos emails do site vão para aqui.',
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'maxLength' => 30,
                'attrs' => ['inputmode' => 'tel', 'autocomplete' => 'off'],
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'opening_hours',
                'label' => 'Horário de atendimento',
                'description' => 'Uma linha por período, com os dias e as horas separados por dois pontos. Por exemplo: Segunda a sexta: 9h00–12h30 e 14h00–17h30',
                'maxLength' => 1000,
                'rows' => 4,
            ],
            [
                'type' => 'color',
                'name' => 'primary_color',
                'label' => 'Cor principal',
                'description' => 'Cabeçalho do site e botões. Se o contraste não chegar ao nível AA, o site usa um tom próximo que chega.',
                'required' => true,
            ],
            [
                'type' => 'color',
                'name' => 'secondary_color',
                'label' => 'Cor secundária',
                'description' => 'Linha por baixo do menu e pormenores.',
                'required' => true,
            ],
        ]);
    }

}
