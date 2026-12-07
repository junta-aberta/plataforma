{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Páginas</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova página</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->title|escape}</a></td>
                    <td>{if $row->published}Publicada{else}Rascunho{/if}</td>
                    <td class="whitespace-nowrap">
                        {if $row->published}<a href="/paginas/{$row->slug|escape}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a> · {/if}
                        <a href="{$content_url}/{$row->id}/apagar">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há páginas.</p>
    {/if}
</div>
{/block}
