<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Platform;

use App\Core\Features\Features;
use App\Form\App;

/**
 * A freguesia in the platform administration: identification (also when it is
 * edited), and, only when it is created, the contacts, the colours, the modules
 * and the first junta admin (the controller removes those when editing: the
 * junta edits its contacts and colours in /gestao/freguesia).
 */
class Tenant extends App {

/**
 * Fields only of the creation.
 *
 * @var array<int, string>
 */
    public const CREATION_FIELDS = ['email', 'phone', 'address', 'primary_color', 'secondary_color', 'features', 'admin_name', 'admin_email'];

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
                'description' => 'Como aparece no site, nos emails e nos documentos. Por exemplo: Freguesia de Vale Exemplo.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'domain',
                'label' => 'Domínio',
                'description' => 'Endereço do site, sem https://. Por exemplo: jf-valeexemplo.pt. O DNS do domínio tem de apontar para esta instalação.',
                'maxLength' => 253,
                'required' => true,
                'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'none'],
            ],
            [
                'type' => 'text',
                'name' => 'slug',
                'label' => 'Identificador',
                'description' => 'Nome curto e único, com letras minúsculas, algarismos e hífenes. Por exemplo: vale-exemplo. Usado nos comandos de consola e nas pastas de ficheiros.',
                'maxLength' => 63,
                'required' => true,
                'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'none'],
            ],
            [
                'type' => 'text',
                'name' => 'concelho',
                'label' => 'Concelho',
                'maxLength' => 100,
            ],
            [
                'type' => 'text',
                'name' => 'distrito',
                'label' => 'Distrito',
                'maxLength' => 100,
            ],
            [
                'type' => 'text',
                'name' => 'concelho_code',
                'label' => 'Código INE do concelho',
                'description' => 'Os 4 algarismos (por exemplo 0308). Servem para os feriados municipais do Calendas nos prazos da caixa de pedidos.',
                'maxLength' => 4,
                'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email da junta',
                'description' => 'Recebe os avisos de pedidos e de ocorrências; as respostas aos emails do site vão para aqui.',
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
                'type' => 'color',
                'name' => 'primary_color',
                'label' => 'Cor principal',
                'description' => 'Cabeçalho do site e botões.',
                'tooltip' => 'Se o contraste não chegar ao nível AA, o site usa um tom próximo que chega.',
                'required' => true,
            ],
            [
                'type' => 'color',
                'name' => 'secondary_color',
                'label' => 'Cor secundária',
                'description' => 'Linha por baixo do menu e pormenores.',
                'required' => true,
            ],
            [
                'type' => 'checkbox',
                'name' => 'features',
                'label' => 'Módulos',
                'description' => 'O que o site da freguesia tem. Pode mudar depois, a qualquer momento.',
                'multiple' => true,
                'options' => Features::available(),
            ],
            [
                'type' => 'text',
                'name' => 'admin_name',
                'label' => 'Nome',
                'maxLength' => 150,
            ],
            [
                'type' => 'email',
                'name' => 'admin_email',
                'label' => 'Email',
                'description' => 'Recebe um link para escolher a palavra-passe e entrar na gestão da freguesia.',
                'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
            ],
        ]);
    }

}
