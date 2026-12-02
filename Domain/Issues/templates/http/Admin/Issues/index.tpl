{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Ocorrências</h1>
    {include file='shared/_flash.tpl'}

    <nav aria-label="Filtrar por estado" class="mt-24">
        <ul class="flex flex-wrap gap-16 list-none">
            {foreach $filters as $key => $item}
            <li><a href="/gestao/ocorrencias?estado={$key}" class="text-m-semibold"{if $key == $filter} aria-current="page"{/if}>{$item[0]|escape}</a></li>
            {/foreach}
        </ul>
    </nav>

    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Local</th>
                    <th scope="col">Recebida</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="/gestao/ocorrencias/{$row->id}" class="text-m-semibold">{$row->number}<span class="sr-only">: abrir a ocorrência</span></a></td>
                    <td>{$row->categoryLabel()|escape}</td>
                    <td>{$row->address|escape}</td>
                    <td>{if $row->confirmed_at}{Content->date value=$row->confirmed_at format='datetime'}{else}—{/if}</td>
                    <td><span class="status-badge status-{$row->status|escape}">{$row->statusLabel()|escape}</span></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Não há ocorrências neste estado.</p>
    {/if}
</div>
{/block}
