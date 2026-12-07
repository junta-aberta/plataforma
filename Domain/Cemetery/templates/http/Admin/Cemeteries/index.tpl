{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/cemiterio">← Cemitério</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">Cemitérios</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo cemitério</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Cemitérios</caption>
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Pesquisa no site</th>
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
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/horario">Horário<span class="sr-only"> de «{$row->name|escape}»</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Pesquisa no site">{if $row->search_enabled}Sim{else}Não{/if}</td>
                    <td><span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}Visível{else}Escondido{/if}</span></td>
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
