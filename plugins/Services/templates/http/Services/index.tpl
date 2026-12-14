{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        {if $documents_only}
        <p class="text-s-regular"><a class="link-standalone" href="/servicos">← Todos os serviços</a></p>
        <h1 class="mt-16 text-2xl-bold text-neutral-900">Atestados e declarações</h1>
        <p class="mt-16 text-m-regular text-neutral-800">Os documentos que a junta emite, o que precisa e como pedir.</p>
        {else}
        <h1 class="text-2xl-bold text-neutral-900">Serviços</h1>
        <p class="mt-16 text-m-regular text-neutral-800">O que a junta trata, os documentos de que precisa e como pedir. Alguns serviços pedem-se pelo site.</p>
        {/if}
        <p class="mt-16 text-m-regular">{if $auth_user_requests}<a href="/servicos/pedidos">Os meus pedidos</a> · {/if}<a href="/consultar-pedido">Consultar um pedido com o código</a></p>
    </div>

    {if $services}
    <ul class="mt-32 card-grid is-wide">
        {foreach $services as $service}
        <li class="content-card is-framed">
            <div class="content-card-body">
                <h2 class="content-card-title"><a href="/servicos/{$service->slug|escape}">{$service->title|escape}</a></h2>
                <p class="content-card-text">{$service->summary|escape}</p>
                <p class="content-card-meta">{$service->requestModeLabel()|escape}{if $service->fee} · {$service->fee|escape}{/if}</p>
            </div>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há serviços publicados.</p>
    {/if}
    {include file='shared/_section_links.tpl' entries=$section_entries}
</div>
{/block}
