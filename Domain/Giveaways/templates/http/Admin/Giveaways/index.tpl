{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Dar e receber</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os objetos que os fregueses oferecem uns aos outros. Retire do site um anúncio que não cumpra as regras (venda, animais, medicamentos, conteúdo ofensivo): quem o pôs recebe um email com o motivo.</p>
    <nav aria-label="Estado dos anúncios" class="mt-24">
        <ul class="admin-tabs">
            <li><a href="/gestao/dar-e-receber" class="admin-tab"{if !$hidden} aria-current="true"{/if}>No site e antigos</a></li>
            <li><a href="/gestao/dar-e-receber?estado=escondidos" class="admin-tab"{if $hidden} aria-current="true"{/if}>Retirados</a></li>
        </ul>
    </nav>
    {include file='shared/_flash.tpl'}
    {if $items}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $items as $item}
        <li class="panel">
            <p class="text-l-bold">{if $item->isPublished($today)}<a href="/dar-e-receber/{$item->id}">{$item->title|escape}</a>{else}{$item->title|escape}{/if}</p>
            <p class="mt-8 text-s-regular text-neutral-800">{$item->categoryLabel()|escape} · {$item->statusLabel()|escape} · {Content->date value=$item->created format='date'}{if isset($givers[$item->user_id])} · {$givers[$item->user_id]->name|escape} ({$givers[$item->user_id]->email|escape}){/if}</p>
            <div class="mt-8 text-m-regular">{Content->paragraphs text=$item->description}</div>
            {if $hidden}
            <p class="mt-8 text-m-regular"><span class="font-semibold">Motivo:</span> {$item->hidden_reason|escape}</p>
            <form method="post" action="/gestao/dar-e-receber/{$item->id}/moderar" class="mt-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="show" value="1">
                <button type="submit" class="button button-secondary">Voltar a mostrar</button>
            </form>
            {else}
            <form method="post" action="/gestao/dar-e-receber/{$item->id}/moderar" class="mt-16 flex flex-wrap items-end gap-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <div class="field-group">
                    <label for="giveaway-reason-{$item->id}" class="field-label">Motivo para retirar</label>
                    <input type="text" id="giveaway-reason-{$item->id}" name="reason" maxlength="255" class="field">
                </div>
                <button type="submit" class="button button-secondary">Retirar do site</button>
            </form>
            {/if}
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">{if $hidden}Nenhum anúncio retirado.{else}Ainda não há anúncios.{/if}</p>
    {/if}
</div>
{/block}
