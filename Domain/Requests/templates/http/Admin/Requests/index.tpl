{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Pedidos e mensagens</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Perguntas, sugestões e reclamações enviadas pelo formulário de contacto do site.</p>
    {include file='shared/_flash.tpl'}

    <nav aria-label="Filtrar por estado" class="mt-24">
        <ul class="flex flex-wrap gap-16 list-none">
            {foreach $filters as $key => $item}
            <li><a href="/gestao/pedidos?estado={$key}" class="text-m-semibold"{if $key == $filter} aria-current="page"{/if}>{$item[0]|escape}</a></li>
            {/foreach}
        </ul>
    </nav>

    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Assunto</th>
                    <th scope="col">Título</th>
                    <th scope="col">De</th>
                    <th scope="col">Recebido</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="/gestao/pedidos/{$row->id}" class="text-m-semibold">{$row->number}<span class="sr-only">: abrir o pedido</span></a></td>
                    <td>{$row->typeLabel()|escape}</td>
                    <td>{$row->subject|escape}</td>
                    <td>{$row->name|escape}</td>
                    <td>{if $row->confirmed_at}{Content->date value=$row->confirmed_at format='datetime'}{else}—{/if}</td>
                    <td><span class="status-badge status-{$row->status|escape}">{$row->statusLabel()|escape}</span></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Não há pedidos neste estado.</p>
    {/if}
</div>
{/block}
