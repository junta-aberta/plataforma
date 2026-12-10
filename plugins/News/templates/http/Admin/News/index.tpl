{* List of the news: tabs by state with their counts (pending, private and
   trash only when they have news), filters by category and title, and the
   actions of each row (edit, see or preview, move to the trash; in the trash,
   restore or delete for good). The buttons submit the Action form, rendered
   once (`form="…"` and `formaction`). *}
{block name='content'}
{Form->open form='News.NewsItem/Action'}{$action_form_id = "form-`$form->id()`"}{Form->close}
<div class="flex flex-col gap-16">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Notícias</h1>
        <div class="flex flex-wrap items-center gap-16">
            <a href="{$content_url}/categorias" class="text-s-regular">Categorias</a>
            <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova notícia</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}

    <nav aria-label="Estado das notícias">
        <ul class="admin-tabs">
            {foreach $tabs as $tab}
            <li><a href="{$tab.url|escape}" class="admin-tab"{if $tab.current} aria-current="true"{/if}>{$tab.label|escape} <span class="admin-tab-count">({$tab.count})</span></a></li>
            {/foreach}
        </ul>
    </nav>

    <form method="get" action="{$content_url}" role="search" aria-label="Filtrar notícias" class="admin-filters px-0 py-0">
        {if $state}<input type="hidden" name="estado" value="{$state|escape}">{/if}
        <div class="flex flex-wrap items-end gap-16">
            {if $categories}
            <div class="field-group">
                <label for="news-category" class="field-label">Categoria</label>
                <select id="news-category" name="categoria" class="field field-select">
                    <option value="">Todas</option>
                    {foreach $categories as $key => $label}
                    <option value="{$key}"{if $key == $category} selected{/if}>{$label|escape}</option>
                    {/foreach}
                </select>
            </div>
            {/if}
            <div class="field-group">
                <label for="news-search" class="field-label">Pesquisar</label>
                <input type="search" id="news-search" name="q" value="{$search|escape}" class="field" aria-describedby="news-search-description">
                <span id="news-search-description" class="sr-only">Título da notícia</span>
            </div>
            <button type="submit" class="button button-secondary">Filtrar</button>
        </div>
    </form>

    {if $state == 'lixo'}
    <p class="admin-muted text-s-regular">As notícias ficam no lixo {$trash_days} dias e depois são apagadas de vez, com as fotografias.</p>
    {/if}

    {if $rows}
    <div class="admin-box admin-list">
        <table>
            <caption class="sr-only">Notícias</caption>
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Autor</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Data</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$row_state = $row->state()}
                <tr>
                    <td>
                        {if $row_state == 'trash'}
                        <span class="admin-list-title">{$row->title|escape}</span>
                        {else}
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>
                        {/if}
                        {if $row->featured} <span class="admin-tag admin-tag-scheduled">Destacada</span>{/if}
                        {if $row->lacksImageDescription()} <span class="admin-tag admin-tag-draft">Fotografia sem descrição</span>{/if}
                        <span class="admin-row-actions">
                            {if $row_state == 'trash'}
                            <button type="submit" form="{$action_form_id|escape}" formaction="{$content_url}/{$row->id}/repor" class="admin-link-button">Repor<span class="sr-only"> «{$row->title|escape}»</span></button>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar de vez<span class="sr-only"> «{$row->title|escape}»</span></a>
                            {else}
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            {if $row->isOut()}
                            <span aria-hidden="true">·</span><a href="/noticias/{$row->slug|escape}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a>
                            {else}
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/pre-visualizar">Pré-visualizar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            {/if}
                            {if $can_publish || !$row->isPublishedOrScheduled()}
                            <span aria-hidden="true">·</span><button type="submit" form="{$action_form_id|escape}" formaction="{$content_url}/{$row->id}/lixo" class="admin-link-button admin-danger-link">Mover para o lixo<span class="sr-only"> «{$row->title|escape}»</span></button>
                            {/if}
                            {/if}
                        </span>
                    </td>
                    <td data-label="Autor">{if $row->author_id && isset($authors[$row->author_id])}{$authors[$row->author_id]|escape}{else}—{/if}</td>
                    <td data-label="Categoria">{if $row->category_id && isset($categories[$row->category_id])}{$categories[$row->category_id]|escape}{else}—{/if}</td>
                    <td><span class="admin-tag {if $row_state == 'published'}admin-tag-published{elseif $row_state == 'scheduled' || $row_state == 'private'}admin-tag-scheduled{else}admin-tag-draft{/if}">{$row->statusLabel()|escape}</span></td>
                    <td data-label="Data">{if $row_state == 'trash'}No lixo desde {Content->date value=$row->trashed_at}{elseif $row->published_at}{Content->date value=$row->published_at format='datetime'}{elseif $row->updated}Alterada a {Content->date value=$row->updated}{else}Criada a {Content->date value=$row->created}{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    <p class="text-s-regular admin-muted">{if $pagination.total == 1}1 notícia{else}{$pagination.total} notícias{/if}{if $pagination.pages > 1}, página {$pagination.page} de {$pagination.pages}{/if}.</p>
    {include file='shared/_pagination.tpl'}
    {elseif $state == 'lixo'}
    <p class="admin-muted">O lixo está vazio.</p>
    {elseif $state || $category || $search}
    <p class="admin-muted">Não há notícias com estes filtros.</p>
    {else}
    <p class="admin-muted">Ainda não há notícias.</p>
    {/if}
</div>
{/block}
