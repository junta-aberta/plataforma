<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Form\Service;

use App\Form\App;
use Services\Model\Table\ServiceRequests;
use Services\Model\Table\Services;

/**
 * A service of the catalog (management area): what it is, how it is
 * requested, the identity check, the witnesses and where it is dealt with.
 * The fields of its online form are managed on the service's page.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $witnessFields = ServiceRequests::WITNESS_FIELDS;
        unset($witnessFields['name']);

        $this->elements()->loadAll([
            [
                'type' => 'text',
                'name' => 'title',
                'label' => 'Nome do serviço',
                'description' => 'Por exemplo: Atestado de residência, Licença de canídeo.',
                'maxLength' => 150,
                'required' => true,
            ],
            [
                'type' => 'text',
                'name' => 'summary',
                'label' => 'Resumo',
                'description' => 'Uma frase, mostrada na lista de serviços.',
                'maxLength' => 255,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'description' => 'Para que serve e quem o pode pedir. Separe os parágrafos com uma linha em branco.',
                'maxLength' => 5000,
                'rows' => 6,
            ],
            [
                'type' => 'textarea',
                'name' => 'required_documents',
                'label' => 'Documentos necessários',
                'description' => 'Um por linha.',
                'maxLength' => 3000,
                'rows' => 4,
            ],
            [
                'type' => 'textarea',
                'name' => 'attendance',
                'label' => 'Atendimento',
                'description' => 'Onde e quando se trata ao balcão, se for diferente do horário da junta.',
                'maxLength' => 1000,
                'rows' => 3,
            ],
            [
                'type' => 'text',
                'name' => 'response_days',
                'label' => 'Prazo de resposta (dias úteis)',
                'tooltip' => 'Conta a partir do pedido; dá o prazo de cada pedido na caixa de pedidos.',
                'attrs' => ['inputmode' => 'numeric', 'maxlength' => '3'],
            ],
            [
                'type' => 'text',
                'name' => 'fee',
                'label' => 'Taxa',
                'description' => 'Por exemplo: 5,00 € ou Gratuito.',
                'tooltip' => 'Só informação; paga-se ao balcão.',
                'maxLength' => 150,
            ],
            [
                'type' => 'textarea',
                'name' => 'fee_table',
                'label' => 'Taxas por categoria',
                'description' => 'Uma categoria por linha: o nome, um ponto e vírgula e o valor em euros. Por exemplo: Cão de companhia; 5,00',
                'tooltip' => 'Para um serviço cuja taxa depende de uma categoria, com os valores aprovados pela junta ou pela assembleia de freguesia. Aparece em tabela na página do serviço, e a pergunta «Categoria da taxa» do formulário oferece estas categorias. Um serviço só se publica com o valor de todas.',
                'maxLength' => 3000,
                'rows' => 4,
            ],
            [
                'type' => 'textarea',
                'name' => 'exemptions',
                'label' => 'Isenções',
                'description' => 'Uma por linha: quem não paga a taxa.',
                'tooltip' => 'Aparecem na página do serviço, e a pergunta «Isenção» do formulário oferece-as.',
                'maxLength' => 3000,
                'rows' => 4,
            ],
            [
                'type' => 'select',
                'name' => 'request_mode',
                'label' => 'Como se pede',
                'required' => true,
                'options' => Services::REQUEST_MODES,
            ],
            [
                'type' => 'select',
                'name' => 'identity_check',
                'label' => 'Verificação de identidade',
                'tooltip' => 'Com identificação presencial, o pedido online exige conta de freguês e a funcionária regista que viu o documento de identificação antes de concluir.',
                'required' => true,
                'options' => Services::IDENTITY_CHECKS,
            ],
            [
                'type' => 'select',
                'name' => 'witnesses',
                'label' => 'Testemunhas',
                'required' => true,
                'options' => ['0' => 'Sem testemunhas', '1' => '1 testemunha', '2' => '2 testemunhas', '3' => '3 testemunhas'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'witness_fields',
                'label' => 'Dados de cada testemunha',
                'description' => 'O nome é sempre pedido. Peça só o que o serviço exige.',
                'multiple' => true,
                'options' => $witnessFields,
            ],
            [
                'type' => 'checkbox',
                'name' => 'witnesses_registered',
                'label' => 'Condição das testemunhas',
                'tooltip' => 'Informação para o freguês; a funcionária confirma-a presencialmente.',
                'options' => [1 => 'As testemunhas têm de estar recenseadas na freguesia'],
            ],
            [
                'type' => 'select',
                'name' => 'handled_in',
                'label' => 'Onde é tratado',
                'required' => true,
                'options' => Services::HANDLED_IN,
            ],
            [
                'type' => 'text',
                'name' => 'external_system',
                'label' => 'Outro sistema',
                'description' => 'Se for tratado noutro sistema. Por exemplo: BDRE (recenseamento eleitoral), Câmara Municipal.',
                'maxLength' => 150,
            ],
            [
                'type' => 'checkbox',
                'name' => 'issues_document',
                'label' => 'Documento',
                'tooltip' => 'O pedido conclui-se com um documento numerado (n.º/ano), assinado e com um código de verificação, que o freguês descarrega na página do pedido. Exige conta de freguês.',
                'options' => [1 => 'Emite um documento (atestado, declaração)'],
            ],
            [
                'type' => 'text',
                'name' => 'document_title',
                'label' => 'Título do documento',
                'description' => 'Por exemplo: Atestado de residência. Em branco, o nome do serviço.',
                'maxLength' => 150,
            ],
            [
                'type' => 'textarea',
                'name' => 'document_text',
                'label' => 'Texto do documento',
                'description' => 'Parágrafos separados por uma linha em branco. {nome} é o nome de quem pediu, {freguesia} e {concelho} os da freguesia, e cada pergunta do formulário entra com a sua chave, por exemplo {nif} (a chave aparece na página do serviço).',
                'maxLength' => 10000,
                'rows' => 10,
            ],
            [
                'type' => 'checkbox',
                'name' => 'restricted',
                'label' => 'Dados sensíveis',
                'tooltip' => 'Os pedidos só são vistos por quem tem a permissão «Tratar pedidos com dados sensíveis».',
                'options' => [1 => 'Os pedidos deste serviço têm dados sensíveis (NIF, rendimentos, agregado familiar, saúde)'],
            ],
            [
                'type' => 'text',
                'name' => 'retention_months',
                'label' => 'Conservação dos pedidos (meses)',
                'tooltip' => 'Os pedidos concluídos ou recusados há mais tempo do que isto são apagados, com os documentos. Em branco, nunca são apagados.',
                'attrs' => ['inputmode' => 'numeric', 'maxlength' => '3'],
            ],
            [
                'type' => 'checkbox',
                'name' => 'published',
                'label' => 'Publicação',
                'options' => [1 => 'Visível no site'],
            ],
        ]);
    }

}
