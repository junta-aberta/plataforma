{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Cortes</h1>
        <a href="{$content_url}/novo" class="button">Novo corte</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os cortes programados de luz, água e outros, a partir dos avisos das entidades. {if $subscribers == 1}1 pessoa recebe{else}{$subscribers} pessoas recebem{/if} os avisos por email.</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Corte</th>
                    <th scope="col">Quando</th>
                    <th scope="col">Email</th>
                    <th scope="col"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}/editar" class="text-m-semibold">{$row->kindLabel()|escape}</a><br><span class="text-s-regular">{$row->area|truncate:80:'…'|escape}</span>{if !$row->published}<br><span class="text-s-semibold">Escondido</span>{/if}</td>
                    <td>{Content->period start=$row->starts_at end=$row->ends_at}</td>
                    <td>{if $row->notified_at}Enviado{else}—{/if}</td>
                    <td><a href="{$content_url}/{$row->id}/apagar">Apagar</a></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há cortes.</p>
    {/if}
</div>
{/block}
