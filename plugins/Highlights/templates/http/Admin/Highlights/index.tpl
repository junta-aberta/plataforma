{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Destaques</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo destaque</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Na página inicial, por esta ordem, em grelha. O destaque marcado para «destacar em grande» aparece em tamanho grande por cima dos outros: com a fotografia, se ela tiver tamanho e proporção suficientes; senão, só com o texto. Um destaque com data de fim sai do site sozinho nessa data e fica aqui como terminado.</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <ol class="mt-32 flex flex-col gap-16 list-none">
        {foreach $rows as $row}
        <li id="destaque-{$row->id}" class="panel flex flex-wrap items-center gap-16">
            {if $row->cover()}{Images->img of=$row sizes='120px' class='w-120 h-80 object-cover rounded shrink-0'}{/if}
            <div class="flex-1">
                <a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->title|escape}</a>
                <p class="mt-8 text-s-regular text-neutral-800">{$row->link_url|escape}{if !$row->published} · Escondido{/if}</p>
                {if $row->hasEnded()}
                <p class="mt-8"><span class="status-badge">Terminado</span> <span class="text-s-regular text-neutral-800">a {Content->date value=$row->ends_at format='datetime'}; já não está no site</span></p>
                {elseif $row->ends_at}
                <p class="mt-8 text-s-regular text-neutral-800">No site até {Content->date value=$row->ends_at format='datetime'}</p>
                {/if}
                {if isset($to_review[$row->id])}
                <div class="notice-box mt-16">
                    <p class="text-s-regular">No site há mais de {$review_days} dias, sem data de fim. Ainda faz sentido estar na página inicial?</p>
                    <div class="mt-8 flex flex-wrap gap-8">
                        <form method="post" action="{$content_url}/{$row->id}/terminar">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button">Terminar agora<span class="sr-only"> «{$row->title|escape}»</span></button>
                        </form>
                        <form method="post" action="{$content_url}/{$row->id}/manter">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button button-secondary">Manter<span class="sr-only"> «{$row->title|escape}»</span></button>
                        </form>
                    </div>
                </div>
                {/if}
                {if $row->featured}<p class="mt-8 text-s-semibold">Destacado em grande{if !$row->hasLargeImage()}: {if $row->cover()}a fotografia não tem tamanho suficiente, aparece só o texto{else}sem fotografia, aparece só o texto{/if}{/if}</p>{/if}
                {if $row->lacksImageDescription()}<p class="mt-8"><span class="status-badge missing-description">Descrição em falta</span></p>{/if}
            </div>
            <div class="flex flex-wrap gap-8">
                {if !$row@first}
                <form method="post" action="{$content_url}/{$row->id}/subir">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <button type="submit" class="button button-secondary">Subir<span class="sr-only"> «{$row->title|escape}»</span></button>
                </form>
                {/if}
                {if !$row@last}
                <form method="post" action="{$content_url}/{$row->id}/descer">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <button type="submit" class="button button-secondary">Descer<span class="sr-only"> «{$row->title|escape}»</span></button>
                </form>
                {/if}
                <a href="{$content_url}/{$row->id}/apagar" class="button button-secondary admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
            </div>
        </li>
        {/foreach}
    </ol>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há destaques.</p>
    {/if}
</div>
{/block}
