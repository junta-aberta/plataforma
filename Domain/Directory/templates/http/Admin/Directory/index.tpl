{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Diretório</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova entrada</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Diretório</caption>
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Telefone</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->name|escape}</a>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->name|escape}»</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Categoria">{$row->categoryLabel()|escape}</td>
                    <td data-label="Telefone">{$row->phone|escape|default:'—'}</td>
                    <td><span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}Visível{else}Escondida{/if}</span>{if $row->published && $row->on_home} <span class="admin-tag admin-tag-scheduled">Na página inicial</span>{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há entradas no diretório.</p>
    {/if}
</div>
{/block}
