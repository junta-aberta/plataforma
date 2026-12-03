{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Notícias</h1>
        <a href="{$content_url}/nova" class="button">Nova notícia</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Publicação</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->title|escape}</a>{if $row->lacksImageDescription()} <span class="status-badge missing-description">Descrição em falta</span>{/if}</td>
                    <td>{$row->statusLabel()|escape}</td>
                    <td>{if $row->published_at}{Content->date value=$row->published_at format='datetime'}{else}—{/if}</td>
                    <td class="whitespace-nowrap">
                        {if $row->statusLabel() == 'Publicada'}<a href="/noticias/{$row->slug|escape}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a> · {/if}
                        <a href="{$content_url}/{$row->id}/apagar">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há notícias.</p>
    {/if}
</div>
{/block}
