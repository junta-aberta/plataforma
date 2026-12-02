{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Documentos</h1>
        <a href="{$content_url}/novo" class="button">Novo documento</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Publicação</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$file = $files[$row->file_id]|default:null}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->title|escape}</a></td>
                    <td>{$row->categoryLabel()|escape}</td>
                    <td>{$row->statusLabel()|escape}</td>
                    <td>{if $row->published_at}{Content->date value=$row->published_at format='datetime'}{else}—{/if}</td>
                    <td class="whitespace-nowrap">
                        {if $file}<a href="/ficheiros/{$file->uuid|escape}">Ficheiro<span class="sr-only"> de «{$row->title|escape}»</span></a> · {/if}
                        <a href="{$content_url}/{$row->id}/apagar">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há documentos.</p>
    {/if}
</div>
{/block}
