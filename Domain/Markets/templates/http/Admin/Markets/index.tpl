{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Feiras e mercados</h1>
        <a href="{$content_url}/nova" class="button">Nova feira</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As candidaturas dos feirantes chegam aos <a href="/gestao/pedidos?tipo=feiras">pedidos</a> e estão também na página de cada feira.</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Candidaturas</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}" class="text-m-semibold">{$row->name|escape}</a></td>
                    <td>{if $row->applications_open}Abertas{if $row->applications_until} até {Content->date value=$row->applications_until format='date'}{/if}{else}Fechadas{/if}</td>
                    <td>{if $row->published}Visível{else}Escondida{/if}</td>
                    <td><a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->name|escape}»</span></a></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há feiras.</p>
    {/if}
</div>
{/block}
