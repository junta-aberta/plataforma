{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Agenda</h1>
        <a href="{$content_url}/novo" class="button">Novo evento</a>
    </div>
    {include file='Admin/shared/_flash.tpl'}
    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Quando</th>
                    <th scope="col">Local</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->title|escape}</a></td>
                    <td>{Content->period start=$row->starts_at end=$row->ends_at}</td>
                    <td>{if $row->location}{$row->location|escape}{else}—{/if}</td>
                    <td class="whitespace-nowrap">
                        <a href="/agenda/{$row->id}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a> ·
                        <a href="{$content_url}/{$row->id}/apagar">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                    </td>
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
