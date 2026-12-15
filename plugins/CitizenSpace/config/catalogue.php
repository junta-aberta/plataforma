<?php
/**
 * Catalogue of the Espaço Cidadão (CitizenSpace\Service\Catalogue), the same for
 * every junta: the services of the State that the Espaços Cidadão of the
 * network (managed by the ARTE, I.P., formerly AMA; Decree-Law 74/2014 and
 * 104/2018) offer, by entity, each with its official page on gov.pt.
 *
 * There is no single national list: each Espaço Cidadão offers part of the
 * catalogue (Decree-Law 74/2014, article 5(5)(c)), and each junta ticks the
 * ones it offers. This list joins the services listed for two Espaços Cidadão
 * on gov.pt/locais-de-atendimento, keeping only those with a page of their own
 * on gov.pt (to link to). Key: 's' + the official code of the service on gov.pt
 * (CES:SRV:<9 digits>), stable across renames. Never taken from a junta's site.
 * A key that leaves the list stops showing on every page.
 *
 * @license EUPL-1.2
 */

return [
    'source' => [
        'label' => 'gov.pt (locais de atendimento)',
        'url' => 'https://www.gov.pt/locais-de-atendimento',
        'checked_on' => '15 de dezembro de 2026',
    ],
    'entities' => [
        'irn' => [
            'label' => 'Cartão de Cidadão (Instituto dos Registos e do Notariado)',
            'services' => [
                's000000462' => ['name' => 'Alterar a morada do Cartão de Cidadão', 'url' => 'https://www.gov.pt/servicos/alterar-a-morada-do-cartao-de-cidadao'],
                's000000459' => ['name' => 'Cancelar o Cartão de Cidadão', 'url' => 'https://www.gov.pt/servicos/cancelar-o-cartao-de-cidadao'],
                's000000544' => ['name' => 'Confirmar a alteração de morada do Cartão de Cidadão', 'url' => 'https://www.gov.pt/servicos/confirmar-a-alteracao-de-morada-do-cartao-de-cidadao'],
                's000000458' => ['name' => 'Renovar o Cartão de Cidadão', 'url' => 'https://www.gov.pt/servicos/renovar-o-cartao-de-cidadao'],
                's000017008' => ['name' => 'Renovação do Cartão de Cidadão para residentes nos concelhos em situação de calamidade', 'url' => 'https://www.gov.pt/servicos/renovacao-do-cartao-de-cidadao-para-residentes-nos-concelhos-em-situacao-de-calamidade'],
            ],
        ],
        'arte' => [
            'label' => 'Chave Móvel Digital e app gov.pt (ARTE)',
            'services' => [
                's000009391' => ['name' => 'Adicionar documentos de identificação na app gov.pt', 'url' => 'https://www.gov.pt/servicos/adicionar-documentos-de-identificacao-na-app-id-gov-pt'],
                's000009417' => ['name' => 'Alterar os dados associados à Chave Móvel Digital', 'url' => 'https://www.gov.pt/servicos/alterar-os-dados-associados-a-chave-movel-digital'],
                's000000019' => ['name' => 'Ativar a Chave Móvel Digital', 'url' => 'https://www.gov.pt/servicos/ativar-a-chave-movel-digital'],
                's000007272' => ['name' => 'Ativar a assinatura digital da Chave Móvel Digital', 'url' => 'https://www.gov.pt/servicos/ativar-a-assinatura-digital-da-chave-movel-digital-cmd-'],
                's000013646' => ['name' => 'Cancelar a Chave Móvel Digital', 'url' => 'https://www.gov.pt/servicos/cancelar-a-chave-movel-digital'],
                's000000460' => ['name' => 'Consultar os processos de cancelamento e/ou renovação online do Cartão de Cidadão', 'url' => 'https://www.gov.pt/servicos/consultar-os-processos-de-cancelamento-e-ou-renovacao-online-do-cartao-de-cidadao'],
                's000012929' => ['name' => 'Desbloquear a Chave Móvel Digital', 'url' => 'https://www.gov.pt/servicos/desbloquear-a-chave-movel-digital'],
                's000013625' => ['name' => 'Pedir a certidão de deferimento tácito', 'url' => 'https://www.gov.pt/servicos/pedir-a-certidao-de-deferimento-tacito'],
            ],
        ],
        'seguranca_social' => [
            'label' => 'Segurança Social',
            'services' => [
                's000009995' => ['name' => 'Agendar atendimento presencial na Segurança Social', 'url' => 'https://www.gov.pt/servicos/agendar-atendimento-presencial-na-seguranca-social'],
                's000007899' => ['name' => 'Alterar a morada e outros dados registados na Segurança Social', 'url' => 'https://www.gov.pt/servicos/alterar-a-morada-e-outros-dados-registados-na-seguranca-social'],
                's000000688' => ['name' => 'Fazer a prova escolar para abono de família, bolsa de estudo e pensão de sobrevivência', 'url' => 'https://www.gov.pt/servicos/pedir-abono-de-familia-para-criancas-e-jovens-prova-escolar'],
                's000000651' => ['name' => 'Obter informações sobre o subsídio para assistência a neto', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-para-assistencia-a-neto'],
                's000000641' => ['name' => 'Obter informações sobre o subsídio parental inicial de um progenitor em caso de impossibilidade do outro', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-parental-inicial-de-um-progenitor-em-caso-de-impossibilidade-do-outro'],
                's000000652' => ['name' => 'Obter informações sobre o subsídio por adoção por licença alargada', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-por-adocao-por-licenca-alargada'],
                's000000644' => ['name' => 'Obter informações sobre o subsídio por riscos específicos', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-por-riscos-especificos'],
                's000000645' => ['name' => 'Obter informações sobre o subsídio social parental inicial de um progenitor em caso de impossibilidade do outro', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-social-parental-inicial-de-um-progenitor-em-caso-de-impossibilidade-do-outro'],
                's000000647' => ['name' => 'Obter informações sobre o subsídio social parental inicial exclusivo do pai', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-social-parental-inicial-exclusivo-do-pai'],
                's000000648' => ['name' => 'Obter informações sobre o subsídio social por riscos específicos', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-social-por-riscos-especificos'],
                's000000980' => ['name' => 'Pedir a pensão de velhice', 'url' => 'https://www.gov.pt/servicos/requerer-a-pensao-de-velhice'],
                's000000868' => ['name' => 'Pedir a pensão de viuvez', 'url' => 'https://www.gov.pt/servicos/requerer-a-pensao-de-viuvez'],
                's000000867' => ['name' => 'Pedir a pensão social de velhice', 'url' => 'https://www.gov.pt/servicos/requerer-a-pensao-social-de-velhice'],
                's000003047' => ['name' => 'Pedir declaração da situação contributiva na Segurança Social', 'url' => 'https://www.gov.pt/servicos/situacao-contributiva-perante-a-seguranca-social-declaracao'],
                's000001543' => ['name' => 'Pedir o Cartão Europeu de Seguro de Doença', 'url' => 'https://www.gov.pt/servicos/requerer-o-cartao-europeu-de-seguro-de-doenca-da-seguranca-social'],
                's000009090' => ['name' => 'Pedir o Número de Identificação da Segurança Social (NISS)', 'url' => 'https://www.gov.pt/servicos/pedir-o-numero-de-identificacao-da-seguranca-social-niss-'],
                's000000660' => ['name' => 'Pedir o Subsídio Social por Adoção', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-social-por-adocao'],
                's000000677' => ['name' => 'Pedir o abono de família pré-natal', 'url' => 'https://www.gov.pt/servicos/requerer-o-abono-de-familia-pre-natal'],
                's000000021' => ['name' => 'Pedir o complemento por dependência', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-complemento-por-dependencia'],
                's000000912' => ['name' => 'Pedir o complemento solidário para idosos', 'url' => 'https://www.gov.pt/servicos/pedir-o-complemento-solidario-para-idosos'],
                's000003636' => ['name' => 'Pedir o reembolso das despesas de funeral à Segurança Social', 'url' => 'https://www.gov.pt/servicos/requerer-o-reembolso-das-despesas-de-funeral-a-seguranca-social'],
                's000001554' => ['name' => 'Pedir o subsídio de doença', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-de-doenca'],
                's000000649' => ['name' => 'Pedir o subsídio parental', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-inicial'],
                's000000642' => ['name' => 'Pedir o subsídio parental alargado', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-parental-alargado'],
                's000000655' => ['name' => 'Pedir o subsídio por adoção', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-por-adocao'],
                's000000943' => ['name' => 'Pedir o subsídio por interrupção da gravidez', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-por-interrupcao-da-gravidez'],
                's000000870' => ['name' => 'Pedir o subsídio por morte', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-por-morte'],
                's000000643' => ['name' => 'Pedir o subsídio por risco clínico durante a gravidez', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-por-risco-clinico-durante-a-gravidez'],
                's000000858' => ['name' => 'Pedir o subsídio social por interrupção da gravidez', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-social-por-interrupcao-da-gravidez'],
                's000000650' => ['name' => 'Pedir o subsídio social por risco clínico durante a gravidez', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-social-por-risco-clinico-durante-a-gravidez'],
                's000000654' => ['name' => 'Pedir subsídio para assistência a filho', 'url' => 'https://www.gov.pt/servicos/obter-informacoes-sobre-o-subsidio-para-assistencia-a-filho'],
                's000000676' => ['name' => 'Receber a majoração do abono para famílias monoparentais', 'url' => 'https://www.gov.pt/servicos/requerer-a-majoracao-do-abono-para-familias-monoparentais'],
                's000000679' => ['name' => 'Receber o abono de família para crianças e jovens', 'url' => 'https://www.gov.pt/servicos/receber-o-abono-de-familia-para-criancas-e-jovens'],
                's000001541' => ['name' => 'Renovar o Cartão Europeu de Seguro de Doença', 'url' => 'https://www.gov.pt/servicos/renovar-o-cartao-europeu-de-seguro-de-doenca-da-seguranca-social'],
                's000000871' => ['name' => 'Requerer o subsídio de funeral à Segurança Social', 'url' => 'https://www.gov.pt/servicos/requerer-o-subsidio-de-funeral-a-seguranca-social'],
                's000003048' => ['name' => 'Situação contributiva perante a Segurança Social - emitir documento de pagamento de valores em dívida', 'url' => 'https://www.gov.pt/servicos/situacao-contributiva-perante-a-seguranca-social-documento-de-pagamento-de-valores-em-divida'],
            ],
        ],
        'financas' => [
            'label' => 'Finanças (Autoridade Tributária e Aduaneira)',
            'services' => [
                's000001285' => ['name' => 'Consultar a declaração e obter comprovativo do IRS', 'url' => 'https://www.gov.pt/servicos/consultar-a-declaracao-e-obter-comprovativo-do-irs'],
                's000000872' => ['name' => 'Consultar dívidas às Finanças', 'url' => 'https://www.gov.pt/servicos/consultar-dividas-fiscais'],
            ],
        ],
        'saude' => [
            'label' => 'Saúde (SNS)',
            'services' => [
                's000001132' => ['name' => 'Consultar as unidades privadas de saúde convencionadas com o SNS', 'url' => 'https://www.gov.pt/servicos/realizar-a-consulta-das-unidades-privadas-de-saude-convencionadas-com-o-sns'],
                's000000454' => ['name' => 'Consultar unidades de saúde', 'url' => 'https://www.gov.pt/servicos/realizar-a-consulta-de-unidades-de-saude'],
                's000001134' => ['name' => 'Marcar consulta médica no hospital', 'url' => 'https://www.gov.pt/servicos/marcar-consulta-medica-no-hospital'],
                's000000545' => ['name' => 'Consultar a lista de espera para cirurgia', 'url' => 'https://www.gov.pt/servicos/consultar-a-lista-de-espera-para-cirurgia'],
                's000001008' => ['name' => 'Marcar uma consulta no centro de saúde', 'url' => 'https://www.gov.pt/servicos/marcar-uma-consulta-no-centro-de-saude'],
                's000000455' => ['name' => 'Pedir a isenção de taxas moderadoras por insuficiência económica', 'url' => 'https://www.gov.pt/servicos/pedir-a-isencao-de-taxas-moderadoras-por-insuficiencia-economica'],
                's000000692' => ['name' => 'Marcar consulta de planeamento familiar', 'url' => 'https://www.gov.pt/servicos/marcar-consulta-de-planeamento-familiar'],
                's000001610' => ['name' => 'Realizar a consulta do Diretório de Informação em Saúde', 'url' => 'https://www.gov.pt/servicos/realizar-a-consulta-do-diretorio-de-informacao-em-saude'],
                's000001419' => ['name' => 'Pesquisar farmácias online', 'url' => 'https://www.gov.pt/servicos/realizar-pesquisa-online-de-farmacias'],
            ],
        ],
        'adse' => [
            'label' => 'ADSE',
            'services' => [
                's000000519' => ['name' => 'Alterar os dados do beneficiário da ADSE', 'url' => 'https://www.gov.pt/servicos/alterar-os-dados-do-beneficiario-da-adse'],
                's000000509' => ['name' => 'Consultar as despesas com prestadores com acordo com a ADSE', 'url' => 'https://www.gov.pt/servicos/consultar-as-despesas-com-prestadores-com-acordo-com-a-adse'],
                's000006868' => ['name' => 'Consultar o estado dos pedidos de reembolso feitos à ADSE', 'url' => 'https://www.gov.pt/servicos/consultar-o-estado-dos-pedidos-de-reembolso-a-adse'],
                's000000510' => ['name' => 'Consultar os descontos feitos anualmente e a utilização que já fez da ADSE', 'url' => 'https://www.gov.pt/servicos/consultar-os-descontos-feitos-anualmente-e-a-utilizacao-que-ja-fez-da-adse'],
                's000006869' => ['name' => 'Consultar os descontos feitos mensalmente para a ADSE', 'url' => 'https://www.gov.pt/servicos/consultar-os-descontos-feitos-mensalmente-para-a-adse'],
                's000000518' => ['name' => 'Consultar os limites de utilização da ADSE', 'url' => 'https://www.gov.pt/servicos/consultar-os-limites-de-utilizacao-da-adse'],
                's000000507' => ['name' => 'Pagar os descontos diretamente à ADSE', 'url' => 'https://www.gov.pt/servicos/entregar-os-descontos-a-adse'],
                's000000522' => ['name' => 'Pedir a declaração para efeitos de IRS da ADSE', 'url' => 'https://www.gov.pt/servicos/pedir-a-declaracao-para-efeitos-de-irs-da-adse'],
                's000000515' => ['name' => 'Pedir a segunda via do cartão de beneficiário da ADSE', 'url' => 'https://www.gov.pt/servicos/pedir-a-segunda-via-do-cartao-de-beneficiario-da-adse'],
                's000000508' => ['name' => 'Pedir o reembolso de despesas de saúde à ADSE', 'url' => 'https://www.gov.pt/servicos/pedir-o-reembolso-de-despesas-de-saude-a-adse'],
                's000000511' => ['name' => 'Pedir uma declaração de complemento de comparticipação (DCC) à ADSE', 'url' => 'https://www.gov.pt/servicos/pedir-uma-declaracao-de-complemento-de-comparticipacao-dcc-a-adse'],
            ],
        ],
        'cga' => [
            'label' => 'Caixa Geral de Aposentações',
            'services' => [
                's000001042' => ['name' => 'Alterar os dados de subscritor da Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/alterar-os-dados-de-subscritor-da-caixa-geral-de-aposentacoes'],
                's000000976' => ['name' => 'Pedir a contagem de tempo de ex-subscritor da CGA', 'url' => 'https://www.gov.pt/servicos/pedir-a-contagem-de-tempo-de-ex-subscritor-da-cga'],
                's000000974' => ['name' => 'Pedir a pensão de sobrevivência da Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/pedir-a-pensao-de-sobrevivencia-da-caixa-geral-de-aposentacoes'],
                's000001900' => ['name' => 'Pedir o pagamento de quotas de subscritor da Caixa Geral de Aposentações em licença sem vencimento', 'url' => 'https://www.gov.pt/servicos/requerer-pagamento-de-quotas-de-subscritor-da-caixa-geral-de-aposentacoes-em-licenca-sem-vencimento'],
                's000000540' => ['name' => 'Pedir o reembolso das despesas de funeral à Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/requerer-o-reembolso-das-despesas-de-funeral-a-caixa-geral-de-aposentacoes'],
                's000000973' => ['name' => 'Pedir o subsídio de funeral à Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/pedir-o-subsidio-de-funeral-a-caixa-geral-de-aposentacoes'],
                's000000971' => ['name' => 'Pedir o subsídio por assistência de terceira pessoa da Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/pedir-o-subsidio-por-assistencia-de-terceira-pessoa-da-caixa-geral-de-aposentacoes'],
                's000000970' => ['name' => 'Pedir o subsídio por morte da Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/pedir-o-subsidio-por-morte-da-caixa-geral-de-aposentacoes'],
                's000000975' => ['name' => 'Pedir uma junta médica de subscritor da Caixa Geral Aposentações', 'url' => 'https://www.gov.pt/servicos/realizar-junta-medica-de-subscritor-da-caixa-geral-aposentacoes'],
                's000000978' => ['name' => 'Simular a aposentação da Caixa Geral de Aposentações', 'url' => 'https://www.gov.pt/servicos/simular-a-aposentacao-da-caixa-geral-de-aposentacoes'],
            ],
        ],
        'imt' => [
            'label' => 'Carta de condução (IMT)',
            'services' => [
                's000000543' => ['name' => 'Pedir a segunda via da carta de condução', 'url' => 'https://www.gov.pt/servicos/pedir-a-segunda-via-da-carta-de-conducao'],
                's000004448' => ['name' => 'Pedir o averbamento do grupo II na carta de condução', 'url' => 'https://www.gov.pt/servicos/pedir-o-averbamento-do-grupo-ii-na-carta-de-conducao'],
                's000000911' => ['name' => 'Pedir o cartão de estacionamento para pessoas com deficiência', 'url' => 'https://www.gov.pt/servicos/pedir-o-cartao-de-estacionamento-para-pessoas-com-deficiencia'],
                's000000542' => ['name' => 'Renovar a carta de condução', 'url' => 'https://www.gov.pt/servicos/revalidar-a-carta-de-conducao'],
                's000004447' => ['name' => 'Revalidar a restrição 997', 'url' => 'https://www.gov.pt/servicos/revalidar-a-restricao-997'],
                's000000629' => ['name' => 'Substituir a carta de condução', 'url' => 'https://www.gov.pt/servicos/substituir-a-carta-de-conducao'],
            ],
        ],
        'ansr' => [
            'label' => 'Segurança rodoviária (ANSR)',
            'services' => [
                's000011993' => ['name' => 'Consultar o histórico de contraordenações rodoviárias', 'url' => 'https://www.gov.pt/servicos/consultar-o-historico-de-contraordenacoes-rodoviarias'],
                's000017194' => ['name' => 'Consultar os pontos da carta de condução', 'url' => 'https://www.gov.pt/servicos/consultar-os-pontos-da-carta-de-conducao'],
            ],
        ],
        'justica' => [
            'label' => 'Registo criminal (Direção-Geral da Administração da Justiça)',
            'services' => [
                's000000605' => ['name' => 'Pedir o Registo Criminal de pessoas', 'url' => 'https://www.gov.pt/servicos/pedir-o-certificado-de-registo-criminal-de-pessoas-singulares'],
                's000000607' => ['name' => 'Realizar pedido de emissão de certificado de contumácia', 'url' => 'https://www.gov.pt/servicos/realizar-pedido-de-emissao-de-certificado-de-contumacia'],
            ],
        ],
        'act' => [
            'label' => 'Condições de trabalho (ACT)',
            'services' => [
                's000009993' => ['name' => 'Agendar atendimento presencial na Autoridade para as Condições do Trabalho (ACT)', 'url' => 'https://www.gov.pt/servicos/agendar-atendimento-presencial-na-autoridade-para-as-condicoes-do-trabalho-act-'],
                's000000831' => ['name' => 'Fazer uma queixa à Autoridade para as Condições do Trabalho (ACT)', 'url' => 'https://www.gov.pt/servicos/fazer-uma-queixa-a-autoridade-para-as-condicoes-do-trabalho-act-'],
                's000000835' => ['name' => 'Pedir informações à Autoridade para as Condições do Trabalho (ACT)', 'url' => 'https://www.gov.pt/servicos/pedir-informacoes-a-autoridade-para-as-condicoes-do-trabalho-act-'],
                's000000830' => ['name' => 'Simular o valor a receber no final do contrato de trabalho', 'url' => 'https://www.gov.pt/servicos/simular-o-valor-a-receber-no-final-do-contrato-de-trabalho'],
            ],
        ],
        'iefp' => [
            'label' => 'Emprego (IEFP)',
            'services' => [
                's000001248' => ['name' => 'Candidatar-se a ofertas de emprego no IEFP', 'url' => 'https://www.gov.pt/servicos/procurar-emprego'],
                's000001251' => ['name' => 'Inscrever-se no centro de emprego', 'url' => 'https://www.gov.pt/servicos/inscrever-se-no-centro-de-emprego'],
            ],
        ],
        'economia' => [
            'label' => 'Feirantes e atividades económicas (Direção-Geral da Economia)',
            'services' => [
                's000002460' => ['name' => 'Exercer a atividade de feirante ou vendedor ambulante', 'url' => 'https://www.gov.pt/servicos/exercer-a-atividade-de-feirante-ou-vendedor-ambulante'],
                's000002462' => ['name' => 'Feirante ou vendedor ambulante - alteração da atividade', 'url' => 'https://www.gov.pt/servicos/feirante-ou-vendedor-ambulante-alteracao-da-atividade'],
                's000002464' => ['name' => 'Feirante ou vendedor ambulante - cessação da atividade', 'url' => 'https://www.gov.pt/servicos/feirante-ou-vendedor-ambulante-cessacao-da-atividade'],
                's000009190' => ['name' => 'Pedir a emissão de comprovativo do Exercício de Atividade Profissional à Direção-Geral da Economia (DGE)', 'url' => 'https://www.gov.pt/servicos/pedir-emissao-de-comprovativo-do-exercicio-de-atividade-profissional-a-direcao-geral-das-atividades-economicas-dgae'],
            ],
        ],
        'igcp' => [
            'label' => 'Certificados de Aforro e do Tesouro (IGCP)',
            'services' => [
                's000001865' => ['name' => 'Pedir o extrato de Certificados de Aforro e de Certificados do Tesouro', 'url' => 'https://www.gov.pt/servicos/pedir-o-extrato-de-certificado-de-aforro-tesouro-tesouro-poupanca-mais-e-tesouro-poupanca-crescimento'],
                's000001065' => ['name' => 'Resgatar Certificados de Aforro', 'url' => 'https://www.gov.pt/servicos/resgatar-certificados-de-aforro'],
                's000001062' => ['name' => 'Resgatar Certificados do Tesouro', 'url' => 'https://www.gov.pt/servicos/resgatar-certificados-do-tesouro'],
                's000001064' => ['name' => 'Subscrever Certificados de Aforro', 'url' => 'https://www.gov.pt/servicos/subscrever-certificados-de-aforro'],
                's000012705' => ['name' => 'Subscrever Certificados do Tesouro', 'url' => 'https://www.gov.pt/servicos/subscrever-certificados-do-tesouro-'],
            ],
        ],
        'adene' => [
            'label' => 'Energia (ADENE)',
            'services' => [
                's000007982' => ['name' => 'Consultar e mudar de tarifário de eletricidade e gás natural através do Poupa Energia', 'url' => 'https://www.gov.pt/servicos/consultar-e-mudar-de-tarifario-de-eletricidade-e-gas-natural-atraves-do-poupa-energia'],
            ],
        ],
        'museus' => [
            'label' => 'Museus e Monumentos de Portugal',
            'services' => [
                's000015991' => ['name' => 'Pedir o bilhete de guia de turismo', 'url' => 'https://www.gov.pt/servicos/pedir-o-bilhete-de-guia-de-turismo'],
            ],
        ],
        'acp' => [
            'label' => 'Automóvel Club de Portugal',
            'services' => [
                's000000850' => ['name' => 'Pedir a segunda via do cartão de sócio ACP', 'url' => 'https://www.gov.pt/servicos/pedir-a-segunda-via-do-cartao-de-socio-acp'],
            ],
        ],
        'cabo_verde' => [
            'label' => 'Casa do Cidadão de Cabo Verde',
            'services' => [
                's000000457' => ['name' => 'Pedir uma Certidão do Registo Criminal de Cabo Verde', 'url' => 'https://www.gov.pt/servicos/emitir-certidoes-de-registo-criminal-cidadaos-de-cabo-verde-'],
                's000000456' => ['name' => 'Pedir uma certidão ao Registo Civil de Cabo Verde', 'url' => 'https://www.gov.pt/servicos/pedir-uma-certidao-ao-registo-civil-de-cabo-verde'],
            ],
        ],
    ],
    'counters' => [
        'sns24' => [
            'label' => 'Balcão SNS 24',
            'description' => 'Para marcar consultas, fazer uma teleconsulta, renovar a medicação habitual, pedir a isenção das taxas moderadoras e atualizar os contactos no SNS, com a ajuda de um mediador.',
            'url' => 'https://www.sns24.gov.pt/pt/servico/balcao-sns-24/',
        ],
        'ctt' => [
            'label' => 'Posto de Correio',
            'description' => 'O posto dos CTT na junta, para os serviços de correio.',
            'url' => 'https://www.ctt.pt/',
        ],
    ],
];
