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
    // The licence of dogs (Decreto-Lei n.º 82/2019, artigo 27.º, in the
    // version of Lei n.º 2/2020). The categories come from the service's fee
    // table and the exemptions from its exemptions, both edited by the junta:
    // the template has the categories and the exemptions of the law, never a
    // value (the service is published only with every value written).
    'dog_licence' => [
        'title' => 'Licença de canídeo',
        'summary' => 'Peça ou renove a licença anual do seu cão.',
        'description' => "Os cães registados no SIAC têm licença da junta de freguesia onde o titular está recenseado, renovada todos os anos (Decreto-Lei n.º 82/2019, artigo 27.º, n.º 1).\n\nNo primeiro ano, o registo no SIAC feito pelo veterinário vale como licença: só a pede à junta quando esse ano terminar (artigo 27.º, n.º 2).\n\nOs cães perigosos ou potencialmente perigosos são diferentes: a licença pede-se até 30 dias depois do registo no SIAC e renova-se todos os anos, com os documentos que a lei exige (artigo 27.º, n.º 3).\n\nA categoria do cão depende do que apresentar: com carta de caçador, cão de caça; com declaração de guarda de bens, cão de guarda; sem estes documentos nem prova de cão-guia, cão de companhia (artigo 27.º, n.º 5).\n\nA taxa é a aprovada pela assembleia de freguesia para cada categoria (artigo 27.º, n.º 6). Não paga quem está numa das isenções (artigo 27.º, n.os 7 e 8).\n\nOs cães para fins militares, policiais ou de segurança do Estado não precisam de licença (artigo 27.º, n.º 4).",
        'required_documents' => implode("\n", [
            'DIAC, o documento de identificação do cão no SIAC (Decreto-Lei n.º 82/2019, artigo 27.º, n.º 1)',
            '[Cão de caça] Carta de caçador (artigo 27.º, n.º 5)',
            '[Cão de guarda] Declaração de guarda de bens (artigo 27.º, n.º 5)',
            '[Cão perigoso ou potencialmente perigoso] Termo de responsabilidade do detentor (artigo 27.º, n.º 3)',
            '[Cão perigoso ou potencialmente perigoso] Certificado do registo criminal do detentor (artigo 27.º, n.º 3)',
            '[Cão perigoso ou potencialmente perigoso] Comprovativo do seguro de responsabilidade civil (artigo 27.º, n.º 3)',
            '[Cão perigoso ou potencialmente perigoso] Boletim sanitário ou DIAC com a vacinação antirrábica válida (artigo 27.º, n.º 3)',
            '[Cão perigoso ou potencialmente perigoso] Comprovativo da esterilização do cão ou da inscrição num livro de origens oficialmente reconhecido (artigo 27.º, n.º 3)',
            '[Cão perigoso ou potencialmente perigoso] Comprovativo de aprovação na formação para detentores destes cães (artigo 27.º, n.º 3)',
            '[Peço isenção da taxa] Comprovativo do motivo da isenção (artigo 27.º, n.os 7 e 8)',
        ]),
        'request_mode' => 'both',
        'identity_check' => 'in_person',
        'witnesses' => 0,
        'witness_fields' => [],
        'handled_in' => 'platform',
        'issues_document' => 0,
        'restricted' => 0,
        'response_days' => 10,
        'retention_months' => 24,
        'fee' => null,
        'fee_table' => implode("\n", [
            'Cão de companhia;',
            'Cão de caça;',
            'Cão de guarda;',
            'Cão perigoso ou potencialmente perigoso;',
        ]),
        'exemptions' => implode("\n", [
            'Cães-guia (Decreto-Lei n.º 82/2019, artigo 27.º, n.º 7, alínea a))',
            'Cães de guarda de estabelecimentos do Estado, corpos administrativos e organismos de beneficência e de utilidade pública (artigo 27.º, n.º 7, alínea b))',
            'Cães recolhidos em instalações de sociedades zoófilas legalmente constituídas e sem fins lucrativos e nos canis municipais (artigo 27.º, n.º 7, alínea c))',
            'Cães detidos por outras entidades públicas para a sensibilização ou a educação para o bem-estar animal (artigo 27.º, n.º 7, alínea d))',
            'Titulares em situação de insuficiência económica (artigo 27.º, n.º 8)',
            'Quem recolheu o cão num centro de recolha oficial de animais (artigo 27.º, n.º 8)',
        ]),
        'note' => 'Antes de publicar: escreva em «Taxas por categoria» os valores aprovados pela assembleia de freguesia, que têm por referência a taxa N de profilaxia médica desse ano e não podem passar do triplo dela (artigo 27.º, n.º 6); acerte as categorias, as isenções e os documentos com o regulamento da junta (n.º 1). As perguntas sobre o seguro e o motivo da isenção dependem dos nomes «Cão perigoso ou potencialmente perigoso» e «Peço isenção da taxa»: se mudar um nome, a página do serviço avisa. Por confirmar: a Lei n.º 12/2022 (Orçamento do Estado para 2022) terá alargado a isenção a quem adota cães em centros de recolha oficial ou em associações zoófilas. Os documentos dos cães perigosos são os da lei especial para que remete o n.º 3 (Decreto-Lei n.º 315/2009, artigo 5.º), segundo a informação da DGAV no SIAC e das autoridades veterinárias.',
        'fields' => [
            [
                'field_key' => 'pedido',
                'label' => 'O que pede',
                'type' => 'choice',
                'options' => "Primeira licença\nRenovação",
                'description' => 'A primeira licença pede-se quando acaba o primeiro ano depois do registo no SIAC (artigo 27.º, n.º 2); a de um cão perigoso, até 30 dias depois (n.º 3).',
                'required' => 1,
            ],
            [
                'field_key' => 'categoria',
                'label' => 'Categoria do cão',
                'type' => 'fee_category',
                'description' => 'Com carta de caçador, cão de caça; com declaração de guarda de bens, cão de guarda; senão, cão de companhia (artigo 27.º, n.º 5).',
                'required' => 1,
            ],
            [
                'field_key' => 'nome_cao',
                'label' => 'Nome do cão',
                'type' => 'text',
                'required' => 1,
            ],
            [
                'field_key' => 'transponder',
                'label' => 'Número do transponder (microchip)',
                'type' => 'text',
                'description' => 'Está no DIAC, o documento de identificação do cão no SIAC.',
                'required' => 1,
            ],
            [
                'field_key' => 'raca',
                'label' => 'Raça',
                'type' => 'text',
                'description' => 'Ou «cruzado».',
                'required' => 1,
            ],
            [
                'field_key' => 'licenca_anterior',
                'label' => 'Número da licença anterior',
                'type' => 'text',
                'description' => 'Está na licença do ano passado.',
                'required' => 1,
                'condition_key' => 'pedido',
                'condition_value' => 'Renovação',
            ],
            [
                'field_key' => 'seguro',
                'label' => 'Seguro de responsabilidade civil',
                'type' => 'text',
                'description' => 'A seguradora e o número da apólice, um dos elementos que a lei exige (artigo 27.º, n.º 3).',
                'required' => 1,
                'condition_key' => 'categoria',
                'condition_value' => 'Cão perigoso ou potencialmente perigoso',
            ],
            [
                'field_key' => 'pede_isencao',
                'label' => 'Isenção da taxa',
                'type' => 'choice',
                'options' => "Não peço isenção\nPeço isenção da taxa",
                'required' => 1,
            ],
            [
                'field_key' => 'isencao',
                'label' => 'Motivo da isenção',
                'type' => 'exemption',
                'description' => 'As isenções da lei e da junta (artigo 27.º, n.os 7 e 8).',
                'required' => 1,
                'condition_key' => 'pede_isencao',
                'condition_value' => 'Peço isenção da taxa',
            ],
        ],
    ],
    // The burn of piles of agricultural or forest debris, registered by the
    // junta for the fregues in the platform «Queimas e Queimadas» of ICNF
    // (fogos.icnf.pt/queimasqueimadas), under Decreto-Lei n.º 82/2021, de 13
    // de outubro. The rules are those of the ICNF user manual (May 2022): a
    // prior communication, answered at once; from 1 June to 31 October, or
    // with unfavourable weather, a request for authorisation to the câmara
    // municipal, answered at most 4 days before the burn. Linked from the
    // fire danger of /tempo once published (ActionLinks 'burn.request').
    'burn' => [
        'title' => 'Registo de queima de amontoados',
        'summary' => 'A junta regista por si, na plataforma do ICNF, a queima de sobrantes agrícolas ou florestais.',
        'description' => "Uma queima de amontoados (ramos, podas, sobrantes agrícolas ou florestais) tem de ser registada antes de se fazer, na plataforma Queimas e Queimadas do ICNF (Decreto-Lei n.º 82/2021, de 13 de outubro). Se não a puder registar sozinho, diga-nos o dia, o local e o que vai queimar: a junta faz o registo por si e envia-lhe o número do registo e o comprovativo.\n\nNa maior parte do ano, o registo é uma comunicação prévia, com resposta imediata. Entre 1 de junho e 31 de outubro, ou se o tempo não estiver favorável, passa a ser um pedido de autorização à câmara municipal, que decide. A resposta só é dada nos 4 dias antes da queima.\n\nCom perigo de incêndio rural muito elevado ou máximo, não é permitido fazer queimas.\n\nNo dia, antes de acender, confirme que a resposta se mantém: pode mudar com o tempo. Leve o comprovativo, para o mostrar à GNR se lho pedirem.",
        'request_mode' => 'both',
        'identity_check' => 'none',
        'witnesses' => 0,
        'witness_fields' => [],
        'handled_in' => 'external',
        'external_system' => 'Plataforma Queimas e Queimadas do ICNF',
        'issues_document' => 0,
        'restricted' => 0,
        'response_days' => 2,
        'retention_months' => 12,
        'fee' => null,
        'note' => 'A junta regista a queima na plataforma Queimas e Queimadas do ICNF (fogos.icnf.pt/queimasqueimadas) em nome de quem pede, com o NIF, o dia, o local no mapa e o motivo, e responde com o número do registo e o comprovativo. Quando é preciso autorização, quem decide é a câmara municipal, não a junta. As regras do texto são as do manual da plataforma do ICNF (versão de maio de 2022); confirme-as com o gabinete técnico florestal do concelho antes de publicar. Se a junta cobrar uma taxa, escreva-a. Linha de apoio do ICNF: 808 200 520 ou 211 389 320, todos os dias das 8h às 21h.',
        'fields' => [
            [
                'field_key' => 'nif',
                'label' => 'NIF de quem faz a queima',
                'type' => 'tax_number',
                'description' => 'O registo no ICNF é feito em nome de quem faz a queima.',
                'required' => 1,
            ],
            [
                'field_key' => 'dia',
                'label' => 'Dia da queima',
                'type' => 'date',
                'description' => 'A resposta só é dada nos 4 dias antes.',
                'required' => 1,
            ],
            [
                'field_key' => 'local',
                'label' => 'Onde vai ser a queima',
                'type' => 'address',
                'description' => 'A morada ou uma indicação do terreno: o nome do lugar, perto de quê.',
                'required' => 1,
            ],
            [
                'field_key' => 'motivo',
                'label' => 'Motivo da queima',
                'type' => 'choice',
                'options' => "Gestão de sobrantes agrícolas\nGestão de sobrantes florestais\nGestão de matos\nQueima fitossanitária\nOutro motivo",
                'required' => 1,
            ],
            [
                'field_key' => 'o_que',
                'label' => 'O que vai queimar',
                'type' => 'textarea',
                'description' => 'E quanto, por exemplo: ramos da poda das videiras, um monte de 2 m³.',
                'required' => 0,
            ],
            [
                'field_key' => 'apoio',
                'label' => 'Precisa de uma equipa de apoio para fazer a queima?',
                'type' => 'yes_no',
                'required' => 1,
            ],
        ],
    ],
];
