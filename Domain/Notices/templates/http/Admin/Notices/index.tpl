{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Avisos</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo aviso</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Avisos</caption>
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Quando acontece</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Publicado até</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>{if $row->urgent} <span class="admin-tag admin-tag-late">Urgente</span>{/if}
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Quando acontece">{if $row->occurs_from}{Content->period start=$row->occurs_from end=$row->occurs_until}{else}—{/if}</td>
                    <td data-label="Estado">{$row->statusLabel()|escape}</td>
                    <td data-label="Publicado até">{if $row->ends_at}{Content->date value=$row->ends_at format='datetime'}{else}—{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há avisos.</p>
    {/if}
</div>
{/block}
