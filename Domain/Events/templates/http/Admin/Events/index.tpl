{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Agenda</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo evento</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Agenda</caption>
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Quando</th>
                    <th scope="col">Local</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            <span aria-hidden="true">·</span><a href="/agenda/{$row->id}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Quando">{Content->period start=$row->starts_at end=$row->ends_at}</td>
                    <td data-label="Local">{if $row->location}{$row->location|escape}{else}—{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há eventos.</p>
    {/if}
</div>
{/block}
