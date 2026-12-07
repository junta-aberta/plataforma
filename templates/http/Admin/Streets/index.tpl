{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Ruas</h1>
        <div class="flex flex-wrap gap-16">
            <a href="{$content_url}/importar" class="button button-secondary">Importar uma lista</a>
            <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova rua</a>
        </div>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A lista aparece no site e é sugerida nas moradas das ocorrências e dos atestados.</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Ruas</caption>
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Código postal</th>
                    <th scope="col">Lugar</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->name|escape}</a>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> {$row->name|escape}</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> {$row->name|escape}</span></a>
                        </span>
                    </td>
                    <td data-label="Código postal">{$row->postal_code|escape|default:'—'}</td>
                    <td data-label="Lugar">{$row->locality|escape|default:'—'}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há ruas. A forma mais rápida é importar a lista oficial.</p>
    {/if}
</div>
{/block}
