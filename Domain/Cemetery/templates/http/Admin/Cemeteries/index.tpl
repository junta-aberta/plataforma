{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/cemiterio">← Cemitério</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">Cemitérios</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo cemitério</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Pesquisa no site</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->name|escape}</a></td>
                    <td>{if $row->search_enabled}Sim{else}Não{/if}</td>
                    <td>{if $row->published}Visível{else}Escondido{/if}</td>
                    <td class="whitespace-nowrap"><a href="{$content_url}/{$row->id}/horario">Horário<span class="sr-only"> de «{$row->name|escape}»</span></a> · <a href="{$content_url}/{$row->id}/apagar">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há cemitérios.</p>
    {/if}
</div>
{/block}
