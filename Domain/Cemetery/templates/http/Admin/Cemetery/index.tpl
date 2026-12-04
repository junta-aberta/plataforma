{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Cemitério</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/cemiterio/cemiterios" class="button button-secondary">Cemitérios</a>
            {if $cemeteries}<a href="/gestao/cemiterio/sepulturas/nova{if $cemetery_filter}?cemiterio={$cemetery_filter}{/if}" class="button">Nova sepultura</a>{/if}
        </div>
    </div>
    {include file='shared/_flash.tpl'}

    {if !$cemeteries}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Comece por <a href="/gestao/cemiterio/cemiterios/novo">registar o cemitério</a>; depois, as sepulturas, as concessões e as inumações.</p>
    {else}

    <dl class="mt-32 grid grid-cols-2 md:grid-cols-4 gap-16">
        {foreach $statuses as $key => $label}
        <div class="panel">
            <dt class="text-s-regular text-neutral-800">{$label|escape}</dt>
            <dd class="text-2xl-bold"><a href="/gestao/cemiterio?estado={$key|escape}{if $cemetery_filter}&amp;cemiterio={$cemetery_filter}{/if}">{$counts[$key]}</a></dd>
        </div>
        {/foreach}
    </dl>

    {if $ending}
    <section aria-labelledby="ending-concessions" class="mt-48">
        <h2 id="ending-concessions" class="text-l-bold">Concessões temporárias a terminar nos próximos {$ending_days} dias</h2>
        <ul class="mt-16 flex flex-col gap-8 list-none">
            {foreach $ending as $concession}
            <li class="panel">
                <a href="/gestao/cemiterio/sepulturas/{$concession->plot_id}" class="text-m-semibold">{if isset($ending_plots[$concession->plot_id])}{$ending_plots[$concession->plot_id]->label()|escape}{else}Sepultura{/if}</a>
                <span class="text-m-regular"> · {$concession->holder_name|escape} · termina a {Content->date value=$concession->ends_on format='date'}</span>
            </li>
            {/foreach}
        </ul>
    </section>
    {/if}

    <section aria-labelledby="plots-list" class="mt-48">
        <h2 id="plots-list" class="text-l-bold">Sepulturas</h2>
        <form method="get" action="/gestao/cemiterio" class="mt-16 flex flex-wrap items-end gap-16">
            {if count($cemeteries) > 1}
            <div class="field-group">
                <label for="plots-cemetery" class="field-label">Cemitério</label>
                <select id="plots-cemetery" name="cemiterio" class="field field-select">
                    <option value="">Todos</option>
                    {foreach $cemeteries as $id => $name}
                    <option value="{$id}"{if $id == $cemetery_filter} selected{/if}>{$name|escape}</option>
                    {/foreach}
                </select>
            </div>
            {/if}
            <div class="field-group">
                <label for="plots-status" class="field-label">Estado</label>
                <select id="plots-status" name="estado" class="field field-select">
                    <option value="">Todos</option>
                    {foreach $statuses as $key => $label}
                    <option value="{$key|escape}"{if $key == $status_filter} selected{/if}>{$label|escape}</option>
                    {/foreach}
                </select>
            </div>
            <div class="field-group">
                <label for="plots-location" class="field-label">Talhão ou número</label>
                <input type="search" id="plots-location" name="local" value="{$location|escape}" class="field" maxlength="60">
            </div>
            <button type="submit" class="button button-secondary">Filtrar</button>
        </form>

        {if $rows}
        <div class="mt-24 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Sepultura</th>
                        {if count($cemeteries) > 1}<th scope="col">Cemitério</th>{/if}
                        <th scope="col">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $rows as $row}
                    <tr>
                        <td><a href="/gestao/cemiterio/sepulturas/{$row->id}" class="text-m-semibold">{$row->label()|escape}</a></td>
                        {if count($cemeteries) > 1}<td>{$cemeteries[$row->cemetery_id]|default:'—'|escape}</td>{/if}
                        <td>{$row->statusLabel()|escape}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {include file='shared/_pagination.tpl'}
        {else}
        <p class="mt-24 text-m-regular text-neutral-800">Nenhuma sepultura com estes filtros.</p>
        {/if}
    </section>
    {/if}
</div>
{/block}
