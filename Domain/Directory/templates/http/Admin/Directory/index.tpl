{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Diretório</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova entrada</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Telefone</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->name|escape}</a></td>
                    <td>{$row->categoryLabel()|escape}</td>
                    <td>{$row->phone|escape|default:'—'}</td>
                    <td>{if $row->published}Visível{if $row->on_home} · na página inicial{/if}{else}Escondida{/if}</td>
                    <td><a href="{$content_url}/{$row->id}/apagar">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a></td>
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
