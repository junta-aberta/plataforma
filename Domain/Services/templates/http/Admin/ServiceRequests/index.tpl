{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/servicos">← Serviços</a></p>
    <h1 class="mt-16 text-2xl-bold">Pedidos de serviços</h1>
    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Pedido</th>
                    <th scope="col">Serviço</th>
                    <th scope="col">Nome</th>
                    <th scope="col">Data</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="/gestao/servicos/pedidos/{$row->id}" class="text-m-semibold">N.º {$row->number}</a></td>
                    <td>{$service_titles[$row->service_id]|default:'—'|escape}</td>
                    <td>{$row->name|escape}</td>
                    <td>{Content->date value=$row->confirmed_at format='date'}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há pedidos.</p>
    {/if}
</div>
{/block}
