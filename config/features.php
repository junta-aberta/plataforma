<?php
/**
 * Features (módulos) que uma freguesia pode ativar ou desativar: chave => nome.
 *
 * O estado por freguesia está em tenant_features. Cada feature corresponde a um
 * domínio em Domain/ (as rotas desse domínio indicam a feature).
 *
 * @license EUPL-1.2
 */

return [
    'noticias' => 'Notícias',
    'avisos' => 'Avisos',
    'agenda' => 'Agenda',
    'documentos' => 'Documentos',
    'paginas' => 'Páginas',
    'orgaos' => 'Órgãos',
    'servicos' => 'Serviços',
    'pedidos' => 'Pedidos',
    'atestados' => 'Atestados',
    'ocorrencias' => 'Ocorrências',
];
