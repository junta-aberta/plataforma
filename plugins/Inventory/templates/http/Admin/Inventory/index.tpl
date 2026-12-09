{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Inventário</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/inventario/exportar{if $export_query}?{$export_query|escape}{/if}" class="button button-secondary">Exportar (CSV)</a>
            <a href="/gestao/inventario/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo bem</a>
        </div>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os bens móveis e imóveis da freguesia: onde estão, quem os tem a cargo, o estado e o histórico. A exportação segue os filtros e serve para o programa de contabilidade, onde ficam a valorização e as amortizações.</p>
    {include file='shared/_flash.tpl'}

    {if $due}
    <section aria-labelledby="inventory-due" class="mt-32 panel">
        <h2 id="inventory-due" class="text-l-bold">Manutenções e inspeções a fazer</h2>
        <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
            {foreach $due as $row}
            <li><a href="/gestao/inventario/{$row.item->id}">N.º {$row.item->reference()} · {$row.item->name|escape}</a>: {$row.event->kindLabel()|lower|escape} {if $row.late}<span class="font-semibold">em atraso desde</span>{else}até{/if} {Content->date value=$row.event->next_due_on format='date'}</li>
            {/foreach}
        </ul>
    </section>
    {/if}

    <form method="get" action="/gestao/inventario" class="mt-32 flex flex-wrap items-end gap-16" role="search">
        <div class="field-group">
            <label for="inventory-q" class="field-label">Procurar</label>
            <input type="search" id="inventory-q" name="q" value="{$filters.words|escape}" class="field" maxlength="100">
        </div>
        <div class="field-group">
            <label for="inventory-category" class="field-label">Categoria</label>
            <select id="inventory-category" name="categoria" class="field">
                <option value="">Todas</option>
                {foreach $categories as $value => $label}
                <option value="{$value}"{if $filters.category == $value} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="field-group">
            <label for="inventory-state" class="field-label">Bens</label>
            <select id="inventory-state" name="estado" class="field">
                <option value="ativos"{if $filters.state == 'ativos'} selected{/if}>Em inventário</option>
                <option value="abatidos"{if $filters.state == 'abatidos'} selected{/if}>Abatidos</option>
                <option value="todos"{if $filters.state == 'todos'} selected{/if}>Todos</option>
            </select>
        </div>
        <button type="submit" class="button button-secondary">Filtrar</button>
    </form>

    {if $items}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Designação</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Localização</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $items as $item}
                <tr>
                    <td>{$item->reference()}</td>
                    <td><a href="/gestao/inventario/{$item->id}" class="text-m-semibold">{$item->name|escape}</a></td>
                    <td>{$item->categoryLabel()|escape}</td>
                    <td>{$item->location|escape}</td>
                    <td>{$item->statusLabel()|escape}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">{if $filters.words || $filters.category || $filters.state != 'ativos'}Nenhum bem corresponde aos filtros.{else}Ainda não há bens no inventário.{/if}</p>
    {/if}
</div>
{/block}
