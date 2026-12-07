{block name='content'}
<div class="flex flex-col gap-16">
    <div class="admin-page-head">
        <div>
            <p class="admin-breadcrumb"><a href="/gestao/noticias">Notícias</a> <span aria-hidden="true" class="admin-muted">›</span></p>
            <h1 class="admin-page-title">Categorias das notícias</h1>
        </div>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova categoria</a>
    </div>
    {include file='shared/_flash.tpl'}
    <p class="admin-muted max-w-prose">Cada notícia pode ter uma categoria. No site, a lista das notícias pode ser filtrada por categoria.</p>
    {if $rows}
    <div class="admin-box admin-list">
        <table>
            <caption class="sr-only">Categorias das notícias</caption>
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Notícias</th>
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
                    <td data-label="Notícias"><a href="/gestao/noticias?categoria={$row->id}">{$counts[$row->id]|default:0}<span class="sr-only"> notícias em «{$row->name|escape}»</span></a></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="admin-muted">Ainda não há categorias.</p>
    {/if}
</div>
{/block}
