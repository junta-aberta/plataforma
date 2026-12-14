{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a class="link-standalone" href="/servicos">← Serviços</a></p>
        <h1 class="mt-16 text-2xl-bold">Os meus pedidos</h1>
        {include file='shared/_flash.tpl'}
        {if $requests}
        <ul class="mt-24 flex flex-col gap-16 list-none">
            {foreach $requests as $request}
            <li class="panel">
                <p class="text-m-semibold"><a class="link-standalone" href="/servicos/pedidos/{$request->id}">{$service_titles[$request->service_id]|default:'Serviço'|escape}</a></p>
                <p class="mt-8 text-s-regular text-neutral-800">{$request->reference()|escape} · {Content->date value=$request->created format='date'}{if $statuses[$request->id]} · <span class="status-badge is-{$statuses[$request->id].tone}">{$statuses[$request->id].label|escape}</span>{/if}</p>
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-24 text-m-regular text-neutral-800">Ainda não fez nenhum pedido. <a href="/servicos">Veja os serviços</a>.</p>
        {/if}
    </div>
</div>
{/block}
