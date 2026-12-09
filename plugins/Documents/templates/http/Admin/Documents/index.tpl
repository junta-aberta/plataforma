{block name='content'}
<div class="flex flex-col gap-16">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Documentos</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo documento</a>
    </div>
    {include file='shared/_flash.tpl'}

    <nav aria-label="Estado dos documentos">
        <ul class="admin-tabs">
            {foreach $tabs as $tab}
            <li><a href="{$tab.url|escape}" class="admin-tab"{if $tab.current} aria-current="true"{/if}>{$tab.label|escape} <span class="admin-tab-count">({$tab.count})</span></a></li>
            {/foreach}
        </ul>
    </nav>

    <form method="get" action="{$content_url}" role="search" aria-label="Filtrar documentos" class="admin-filters px-0 py-0">
        {if $state}<input type="hidden" name="estado" value="{$state|escape}">{/if}
        <div class="flex flex-wrap items-end gap-16">
            <div class="field-group">
                <label for="documents-category" class="field-label">Categoria</label>
                <select id="documents-category" name="categoria" class="field field-select">
                    <option value="">Todas</option>
                    {foreach $categories as $key => $label}
                    <option value="{$key|escape}"{if $key == $category} selected{/if}>{$label|escape}</option>
                    {/foreach}
                </select>
            </div>
            {if $years}
            <div class="field-group">
                <label for="documents-year" class="field-label">Ano</label>
                <select id="documents-year" name="ano" class="field field-select">
                    <option value="">Todos</option>
                    {foreach $years as $option}
                    <option value="{$option}"{if $option == $year} selected{/if}>{$option}</option>
                    {/foreach}
                </select>
            </div>
            {/if}
            <div class="field-group">
                <label for="documents-search" class="field-label">Pesquisar</label>
                <input type="search" id="documents-search" name="q" value="{$search|escape}" class="field" aria-describedby="documents-search-description">
                <span id="documents-search-description" class="sr-only">Título do documento</span>
            </div>
            <button type="submit" class="button button-secondary">Filtrar</button>
        </div>
    </form>

    {if $rows}
    <div class="admin-box admin-list">
        <table>
            <caption class="sr-only">Documentos</caption>
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Data de publicação</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$file = $files[$row->file_id]|default:null}
                {$status = $row->statusLabel()}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            {if $file}<span aria-hidden="true">·</span><a href="/ficheiros/{$file->uuid|escape}">Ver o ficheiro<span class="sr-only"> de «{$row->title|escape}»</span></a>{/if}
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Categoria">{$row->categoryLabel()|escape}</td>
                    <td><span class="admin-tag {if $status == 'Publicado'}admin-tag-published{elseif $status == 'Agendado'}admin-tag-scheduled{else}admin-tag-draft{/if}">{$status|escape}</span></td>
                    <td data-label="Publicação">{if $row->published_at}{Content->date value=$row->published_at format='datetime'}{else}—{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    <p class="text-s-regular admin-muted">{if $pagination.total == 1}1 documento{else}{$pagination.total} documentos{/if}{if $pagination.pages > 1}, página {$pagination.page} de {$pagination.pages}{/if}.</p>
    {include file='shared/_pagination.tpl'}
    {elseif $state || $category || $year || $search}
    <p class="admin-muted">Não há documentos com estes filtros.</p>
    {else}
    <p class="admin-muted">Ainda não há documentos.</p>
    {/if}
</div>
{/block}
