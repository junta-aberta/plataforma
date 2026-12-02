{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Atestados</h1>
        {if $is_admin}<a href="/gestao/atestados/configuracao" class="button button-secondary">Assinatura dos atestados</a>{/if}
    </div>
    {include file='shared/_flash.tpl'}
    {if !$has_signatory}
    <p class="mt-24 form-alert">Ainda não está definido quem assina os atestados.{if $is_admin} <a href="/gestao/atestados/configuracao">Definir agora</a>.{else} Peça ao administrador da junta.{/if}</p>
    {/if}

    <nav aria-label="Filtrar por estado" class="mt-24">
        <ul class="flex flex-wrap gap-16 list-none">
            {foreach $filters as $key => $item}
            <li><a href="/gestao/atestados?estado={$key}" class="text-m-semibold"{if $key == $filter} aria-current="page"{/if}>{$item[0]|escape}</a></li>
            {/foreach}
        </ul>
    </nav>

    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Pedido</th>
                    <th scope="col">Atestado</th>
                    <th scope="col">Nome</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="/gestao/atestados/{$row->id}" class="text-m-semibold">{Content->date value=$row->created format='date'}<span class="sr-only">: abrir o pedido de {$row->full_name|escape}</span></a></td>
                    <td>{$row->typeLabel()|escape}{if $row->reference()} n.º {$row->reference()|escape}{/if}</td>
                    <td>{$row->full_name|escape}</td>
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
