<?php
/**
 * Services module: the ready-made services a junta adds to its catalog in one
 * step (/gestao/servicos/modelos). Only data: each one becomes an ordinary
 * service of the catalog, hidden until the junta reviews it, with the fields
 * of its online form. Key => the values of the service (`services` columns),
 * `fields` (`service_fields`) and `note` (what the management area says about
 * it, pt-PT).
 *
 * @license EUPL-1.2
 */

return [
    'meeting' => [
        'title' => 'Pedido de reunião com o executivo',
        'summary' => 'Marque uma reunião com o presidente ou outro membro da junta.',
        'description' => "Diga-nos o assunto e com quem quer falar. A junta responde com uma proposta de dia e hora.\n\nSe preferir, a conversa pode ser por telefone.",
        'request_mode' => 'both',
        'identity_check' => 'none',
        'witnesses' => 0,
        'witness_fields' => [],
        'handled_in' => 'platform',
        'issues_document' => 0,
        'restricted' => 0,
        'response_days' => 10,
        'retention_months' => 12,
        'fee' => 'Gratuito',
        'note' => 'O freguês diz o assunto, com quem quer falar e quando lhe dá jeito; a junta responde com a data.',
        'fields' => [
            [
                'field_key' => 'assunto',
                'label' => 'Assunto',
                'type' => 'text',
                'description' => 'Em poucas palavras, o que quer tratar.',
                'required' => 1,
            ],
            [
                'field_key' => 'pormenores',
                'label' => 'Mais pormenores',
                'type' => 'textarea',
                'description' => 'O que ajuda a junta a preparar a reunião.',
                'required' => 0,
            ],
            [
                'field_key' => 'com_quem',
                'label' => 'Com quem quer falar',
                'type' => 'choice',
                'options' => "Presidente da Junta\nOutro membro do executivo\nQualquer membro do executivo",
                'required' => 1,
            ],
            [
                'field_key' => 'como',
                'label' => 'Como prefere a reunião',
                'type' => 'choice',
                'options' => "Na junta\nPor telefone",
                'required' => 1,
            ],
            [
                'field_key' => 'disponibilidade',
                'label' => 'Dias e horas que lhe dão jeito',
                'type' => 'text',
                'description' => 'Por exemplo: terças de manhã, ou depois das 17h00.',
                'required' => 0,
            ],
        ],
    ],
    'document_access' => [
        'title' => 'Acesso a documentos administrativos',
        'summary' => 'Peça para consultar ou receber cópia de documentos da junta.',
        'description' => "Qualquer pessoa pode pedir acesso aos documentos administrativos da junta, sem ter de dizer para quê (Lei n.º 26/2016, de 22 de agosto). A junta responde no prazo de 10 dias úteis.\n\nA consulta é gratuita. As cópias podem ter custo, segundo a tabela de taxas da junta: se for o caso, a junta diz-lhe o valor antes de as fazer.\n\nOs documentos com dados pessoais de outras pessoas só podem ser mostrados em certos casos; a junta explica-lhe se for o caso.",
        'request_mode' => 'both',
        'identity_check' => 'none',
        'witnesses' => 0,
        'witness_fields' => [],
        'handled_in' => 'platform',
        'issues_document' => 0,
        'restricted' => 0,
        'response_days' => 10,
        'retention_months' => 24,
        'fee' => 'Consulta gratuita; as cópias seguem a tabela de taxas',
        'note' => 'O direito de acesso da Lei n.º 26/2016: o prazo de resposta é de 10 dias.',
        'fields' => [
            [
                'field_key' => 'documentos',
                'label' => 'Que documentos pretende',
                'type' => 'textarea',
                'description' => 'Seja o mais concreto possível. Por exemplo: a ata da reunião do executivo de 12 de março de 2026.',
                'required' => 1,
            ],
            [
                'field_key' => 'forma',
                'label' => 'Como quer aceder',
                'type' => 'choice',
                'options' => "Consulta presencial, na junta\nCópia digital, por email\nCópia em papel",
                'required' => 1,
            ],
        ],
    ],
];
