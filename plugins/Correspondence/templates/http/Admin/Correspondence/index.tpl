{* The register of the correspondence: the filters (direction, year,
   words, still to handle), the entries and the export. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Correspondência</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/correspondencia/exportar{if $export_query}?{$export_query|escape}{/if}" class="button button-secondary">Exportar (CSV)</a>
            <a href="/gestao/correspondencia/nova?tipo=saida" class="button button-secondary">{include file='shared/_icon.tpl' name='plus' size=18}Nova saída</a>
            <a href="/gestao/correspondencia/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova entrada</a>
        </div>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O registo do que entra e sai da junta: cartas, emails e documentos entregues em mão, e os ofícios da junta. Cada registo tem um número por ano (E para as entradas, S para as saídas), que não muda.</p>
    {include file='shared/_flash.tpl'}

    <nav aria-label="Vista" class="mt-24 flex flex-wrap gap-16 text-m-regular">
        {if $filters.pending}<a href="/gestao/correspondencia">Todas</a>{else}<span aria-current="page" class="font-semibold">Todas</span>{/if}
        {if $filters.pending}<span aria-current="page" class="font-semibold">Por tratar ({$pending_count})</span>{else}<a href="/gestao/correspondencia?estado=por-tratar">Por tratar ({$pending_count})</a>{/if}
    </nav>

    {if !$filters.pending}
    <form method="get" action="/gestao/correspondencia" class="mt-16 flex flex-wrap items-end gap-16" role="search">
        <div class="field-group">
            <label for="correspondence-q" class="field-label">Procurar</label>
            <input type="search" id="correspondence-q" name="q" value="{$filters.words|escape}" class="field" maxlength="100">
        </div>
        <div class="field-group">
            <label for="correspondence-type" class="field-label">Tipo</label>
            <select id="correspondence-type" name="tipo" class="field">
                <option value="">Entradas e saídas</option>
                <option value="entradas"{if $filters.type == 'entradas'} selected{/if}>Entradas</option>
                <option value="saidas"{if $filters.type == 'saidas'} selected{/if}>Saídas</option>
            </select>
        </div>
        {if $years}
        <div class="field-group">
            <label for="correspondence-year" class="field-label">Ano</label>
            <select id="correspondence-year" name="ano" class="field">
                <option value="">Todos</option>
                {foreach $years as $year}
                <option value="{$year}"{if $filters.year == $year} selected{/if}>{$year}</option>
                {/foreach}
            </select>
        </div>
        {/if}
        <button type="submit" class="button button-secondary">Filtrar</button>
    </form>
    {/if}

    {if $entries}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <caption class="sr-only">Correspondência</caption>
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Data</th>
                    <th scope="col">Remetente ou destinatário</th>
                    <th scope="col">Assunto</th>
                    <th scope="col">Prazo</th>
                </tr>
            </thead>
            <tbody>
                {foreach $entries as $entry}
                <tr>
                    <td><a href="/gestao/correspondencia/{$entry->id}" class="font-semibold">{$entry->code()|escape}</a><br><span class="text-s-regular">{$entry->directionLabel()|escape}</span></td>
                    <td>{Content->date value=$entry->entry_on format='date'}<br><span class="text-s-regular">{$entry->mediumLabel()|escape}</span></td>
                    <td>{$entry->party|escape}</td>
                    <td>{$entry->subject|escape}</td>
                    <td>
                        {if $entry->direction === 'in'}
                            {if $entry->done_on}Tratada{elseif $entry->due_on}{if $entry->isOverdue($today)}<strong class="text-danger-700">Passou a {Content->date value=$entry->due_on format='date'}</strong>{else}Até {Content->date value=$entry->due_on format='date'}{/if}{else}Por tratar{/if}
                        {/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {if $pagination}{include file='shared/_pagination.tpl'}{/if}
    {else}
    <p class="mt-24 text-m-regular">{if $filters.pending}Nenhuma entrada por tratar.{else}Nenhum registo.{/if}</p>
    {/if}
</div>
{/block}
