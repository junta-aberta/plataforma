{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Feiras e mercados</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova feira</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As candidaturas dos feirantes chegam aos <a href="/gestao/pedidos?tipo=feiras">pedidos</a> e estão também na página de cada feira.</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Feiras</caption>
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Candidaturas</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}" class="admin-list-title">{$row->name|escape}</a>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}">Datas, bancas e candidaturas<span class="sr-only"> de «{$row->name|escape}»</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->name|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Candidaturas">{if $row->applications_open}Abertas{if $row->applications_until} até {Content->date value=$row->applications_until format='date'}{/if}{else}Fechadas{/if}</td>
                    <td><span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}Visível{else}Escondida{/if}</span></td>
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
