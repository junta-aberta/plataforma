{* Accessibility statement of the tenant (Decreto-Lei n.º 83/2018), generated
   from its data (App\Controller\Legal::accessibility()), in the structure of
   the statements made with AMA's generator: I. conformance status, II.
   preparation, III. contact, IV. other evidence, V. complaints. *}
{block name='content'}
<article class="content py-48 legal-page">
    <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">Declaração de acessibilidade</h1>
    <p class="mt-8 text-s-regular text-neutral-700">Atualizada a <time datetime="{Content->isoDate value=$evaluated_on}">{Content->date value=$evaluated_on}</time></p>

    <p class="mt-24">A {$tenant->name|escape} compromete-se a tornar o seu sítio web <strong>{$tenant->domain|escape}</strong> acessível, em conformidade com o Decreto-Lei n.º 83/2018, de 19 de outubro, que transpõe a Diretiva (UE) 2016/2102 do Parlamento Europeu e do Conselho, relativa à acessibilidade dos sítios web e das aplicações móveis de organismos do setor público.</p>

    <h2>I. Estado de conformidade</h2>
    <p>O sítio web <strong>{$tenant->domain|escape}</strong> está <strong>{$status_label|escape}</strong> com o Decreto-Lei n.º 83/2018, de 19 de outubro, que tem como referência as Diretrizes de Acessibilidade para Conteúdo Web (WCAG 2.1), nível AA.{if $status !== 'full'} As não conformidades são indicadas abaixo.{/if}</p>
    {if $status !== 'full'}
    <h3>Conteúdo não acessível</h3>
    {if $tenant->accessibility_issues}
    {Content->paragraphs text=$tenant->accessibility_issues}
    {else}
    <p>A avaliação completa do sítio ainda não foi concluída. Os conteúdos não acessíveis que se encontrarem serão indicados aqui.</p>
    {/if}
    {/if}

    <h2>II. Elaboração da presente declaração</h2>
    <p>Esta declaração foi atualizada a <time datetime="{Content->isoDate value=$evaluated_on}">{Content->date value=$evaluated_on}</time>.</p>
    {if $tenant->accessibility_method}
    {Content->paragraphs text=$tenant->accessibility_method}
    {/if}
    <p>O sítio é feito com a plataforma Junta Aberta, desenhada para cumprir as WCAG 2.1, nível AA: contraste mínimo de 4,5:1 nas cores de cada freguesia, navegação completa por teclado com o foco sempre visível, ligação para saltar para o conteúdo, regiões e títulos para os leitores de ecrã, formulários com os rótulos e os erros associados aos campos, imagens com descrição e páginas que se adaptam à largura do ecrã e à ampliação do texto.</p>

    <h2>III. Contacto e solicitação de informação relativa ao sítio web</h2>
    <p>Para contactar, enviar sugestões, apresentar reclamações ou pedir informação sobre a acessibilidade deste sítio, ou para pedir um conteúdo num formato acessível, utilize os seguintes meios:</p>
    <ul class="legal-list">
        {if $tenant->email}<li>Email: <a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></li>{/if}
        {if $tenant->phone}<li>Telefone: <a href="tel:{$tenant->phone|replace:' ':''|escape}">{$tenant->phone|escape}</a> {Content->phoneNote number=$tenant->phone}</li>{/if}
        {if $tenant->address}<li>Morada: {$tenant->address|escape}</li>{/if}
    </ul>

    <h2>IV. Denúncia de situações de discriminação</h2>
    <p>Nos termos do artigo 13.º do Decreto-Lei n.º 83/2018, se considerar que foi discriminado por causa de uma deficiência no acesso a este sítio, pode apresentar queixa ao Instituto Nacional para a Reabilitação, I.P. (<a href="https://www.inr.pt" rel="noopener noreferrer">INR, I.P.</a>), ao abrigo da Lei n.º 46/2006, de 28 de agosto, e do Decreto-Lei n.º 34/2007, de 15 de fevereiro.</p>

    <p class="mt-32 text-s-regular text-neutral-700">Esta declaração foi gerada pela plataforma Junta Aberta a partir dos dados indicados pela {$tenant->name|escape}, em conformidade com o Decreto-Lei n.º 83/2018, de 19 de outubro.</p>
</article>
{/block}
