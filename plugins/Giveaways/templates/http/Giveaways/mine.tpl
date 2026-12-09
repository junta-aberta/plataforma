{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold text-neutral-900">Os meus anúncios</h1>
        <a href="/dar-e-receber/oferecer" class="button">Oferecer um objeto</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $items}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $items as $item}
        <li class="panel">
            <h2 class="text-l-bold"><a href="/dar-e-receber/{$item->id}">{$item->title|escape}</a></h2>
            <p class="mt-8 text-m-regular">{$item->statusLabel()|escape}{if $item->hidden_at} · <span class="text-m-semibold">retirado pela junta</span>: {$item->hidden_reason|escape}{elseif $item->expiresOn() < $today} · já saiu do site{elseif $item->status != 'given'} · no site até {Content->date value=$item->expires_on format='date'}{/if}</p>
            <div class="mt-16 flex flex-wrap gap-8">
                {if !$item->hidden_at}
                {foreach ['available' => 'Disponível', 'reserved' => 'Reservado', 'given' => 'Já foi dado'] as $value => $label}
                {if $item->status != $value}
                <form method="post" action="/dar-e-receber/{$item->id}/estado">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <input type="hidden" name="status" value="{$value}">
                    <button type="submit" class="button button-secondary">{$label}</button>
                </form>
                {/if}
                {/foreach}
                <form method="post" action="/dar-e-receber/{$item->id}/estado">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <input type="hidden" name="status" value="renew">
                    <button type="submit" class="button button-secondary">Renovar</button>
                </form>
                {/if}
                <a href="/dar-e-receber/{$item->id}/apagar" class="button button-secondary">Apagar</a>
            </div>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não pôs nenhum anúncio.</p>
    {/if}
</div>
{/block}
