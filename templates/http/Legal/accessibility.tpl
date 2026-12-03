{* Accessibility statement of the tenant (Decreto-Lei n.º 83/2018), generated
   from its data (App\Controller\Legal::accessibility()).

   Machine-readable markup of AMA's generator (Gerador WAI-Tools PT), read by
   the Observatório Português da Acessibilidade Web (amagovpt/monitor-server,
   accessibility-statement-module): the page is recognised as a statement with
   .mr, .mr-t-type, .mr-conformance-status (.conformance-output inside it),
   .mr-date (Y-m-d) and .mr-manual-summary; it is complete with an automatic
   and a manual evaluation. Each item of an evaluation list starts with
   "(Y-m-d)", has the link to its report, and a list of "Name: value" whose
   names are exactly those of LegalInformation::EVALUATIONS. Do not change the
   classes, the order of the elements nor those names. *}
{block name='content'}
<article class="content py-48 legal-page accessibility-statement">
    <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">Declaração de acessibilidade</h1>
    <p class="mt-8 text-s-regular text-neutral-700">Atualizada a <time datetime="{$evaluated_on|escape}">{Content->date value=$evaluated_on}</time></p>

    <!-- Marcação machine-readable do modelo do Gerador WAI-Tools PT da AMA (classes mr-*), lida pelo Observatório Português da Acessibilidade Web. -->
    <p class="mt-24">
        <span class="mr mr-e-intro"><span>A</span></span>
        <span class="mr mr-e-name"><span>{$tenant->name|escape}</span></span>
        compromete-se a disponibilizar
        <span class="mr mr-t-type"><span class="target-type">o sítio Web</span></span>
        <a href="/" class="siteurl"><span class="mr mr-t-desc"><span class="target-name">{$tenant->domain|escape}</span></span></a>, em conformidade com o Decreto-Lei n.º 83/2018, de 19 de outubro, que transpõe a Diretiva (UE) 2016/2102 do Parlamento Europeu e do Conselho, relativa à acessibilidade dos sítios Web e das aplicações móveis.
    </p>

    <h2 id="n1">I. Estado de conformidade</h2>
    <p>
        <span class="target-type">O sítio Web</span>
        <a href="/" class="siteurl"><span class="target-name">{$tenant->domain|escape}</span></a>
        da <span>{$tenant->name|escape}</span> está
        <span class="mr mr-conformance-status"><span class="conformance-output">{$status_label|escape}</span></span>
        para com o Decreto-Lei n.º 83/2018, de 19 de outubro.{if $status !== 'full'} As não conformidades são indicadas abaixo.{/if}
    </p>
    {if $status !== 'full'}
    <h3>Conteúdo não acessível</h3>
    {if $tenant->accessibility_issues}
    {Content->paragraphs text=$tenant->accessibility_issues}
    {else}
    <p>A avaliação completa do sítio ainda não foi concluída. Os conteúdos não acessíveis que se encontrarem serão indicados aqui.</p>
    {/if}
    {/if}

    <h2 id="n2">II. Elaboração da presente declaração de acessibilidade e usabilidade</h2>
    <p>Esta declaração foi atualizada a <span class="mr mr-date"><span>{$evaluated_on|escape}</span></span>.</p>
    <p>De acordo com o artigo 9.º do Decreto-Lei n.º 83/2018, as entidades adotam os procedimentos de monitorização a seguir apresentados. Os procedimentos A e B são obrigatórios; o procedimento C é recomendado.</p>
    {foreach $evaluation_kinds as $kind => $definition}
    <p class="mt-16"><strong>{$definition.title|escape}:</strong></p>
    {if isset($evaluations[$kind])}
    {$evaluation = $evaluations[$kind]}
    <div class="mr {$definition.selector}"><ol><li>({$evaluation.date|escape}). Relatório: <a href="{$evaluation.report_url|escape}">{$evaluation.report_title|default:$definition.report|escape}</a><ul>{foreach $definition.fields as $field => $name}{if isset($evaluation[$field])}<li>{$name|escape}: {$evaluation[$field]|escape}{if $field === 'pages'} páginas.{/if}</li>{/if}{/foreach}</ul></li></ol></div>
    {else}
    <div class="mr {$definition.selector}"><p>{if $definition.required}Ainda não foi feita.{else}Ainda não foram feitos.{/if}</p></div>
    {/if}
    {/foreach}

    <h2 id="n3">III. Contacto e solicitação de informação relativa ao sítio Web</h2>
    <p>Para contactar, enviar sugestões, apresentar reclamações ou pedir informação sobre a acessibilidade deste sítio, ou para pedir um conteúdo num formato acessível, utilize os seguintes meios:</p>
    <div class="mr mr-contacts"><dl>{if $tenant->email}<dt>Correio eletrónico:</dt><dd><a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></dd>{/if}{if $tenant->phone}<dt>Telefone:</dt><dd><a href="tel:{$tenant->phone|replace:' ':''|escape}">{$tenant->phone|escape}</a> {Content->phoneNote number=$tenant->phone}</dd>{/if}{if $tenant->address}<dt>Morada:</dt><dd>{$tenant->address|escape}</dd>{/if}</dl></div>

    <h2 id="n4">IV. Outras evidências</h2>
    {if $seal}
    <p>O sítio Web {$tenant->domain|escape} da {$tenant->name|escape} encontra-se certificado com o selo <span class="mr mr-seal">{$seal|escape}</span> de usabilidade e acessibilidade.</p>
    {/if}
    {if $tenant->accessibility_evidence}
    <span class="mr mr-seal-other"><span id="accstmnt_additional_evidence_summary">{$tenant->accessibility_evidence|escape|nl2br}</span></span>
    {/if}
    <p>O sítio é feito com a plataforma Junta Aberta, desenhada para cumprir as WCAG 2.1, nível AA: contraste mínimo de 4,5:1 nas cores de cada freguesia, navegação completa por teclado com o foco sempre visível, ligação para saltar para o conteúdo, regiões e títulos para os leitores de ecrã, formulários com os rótulos e os erros associados aos campos, imagens com descrição e páginas que se adaptam à largura do ecrã e à ampliação do texto.</p>

    <h2 id="n5">V. Denúncia de situações de discriminação</h2>
    <p>Nos termos do artigo 13.º do Decreto-Lei n.º 83/2018, se considerar que foi discriminado por causa de uma deficiência no acesso a este sítio, pode apresentar queixa ao Instituto Nacional para a Reabilitação, I.P. (<a href="https://www.inr.pt" rel="noopener noreferrer">INR, I.P.</a>), ao abrigo da Lei n.º 46/2006, de 28 de agosto, e do Decreto-Lei n.º 34/2007, de 15 de fevereiro.</p>

    <hr class="mt-32">
    <p class="mt-16 text-s-regular text-neutral-700">Esta declaração segue o modelo do Gerador WAI-Tools PT da AMA e foi gerada pela plataforma Junta Aberta a partir dos dados indicados pela {$tenant->name|escape}, em conformidade com o Decreto-Lei n.º 83/2018, de 19 de outubro.</p>
</article>
{/block}
