{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Pedidos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Tudo o que chegou à junta: mensagens de contacto, ocorrências e pedidos de serviços. Os que estão por tratar aparecem por ordem de prazo.</p>

    <form method="get" action="/gestao/pedidos" class="mt-24 flex flex-wrap items-end gap-16">
        <div class="field-group">
            <label for="inbox-type" class="field-label">Tipo</label>
            <select id="inbox-type" name="tipo" class="field field-select">
                <option value="">Todos</option>
                {foreach $type_options as $key => $label}
                <option value="{$key|escape}"{if $key == $type_filter} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="field-group">
            <label for="inbox-status" class="field-label">Estado</label>
            <select id="inbox-status" name="estado" class="field field-select">
                {foreach $status_filters as $key => $filter}
                <option value="{$key|escape}"{if $key == $status_filter} selected{/if}>{$filter[0]|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="field-group">
            <label for="inbox-assignee" class="field-label">Responsável</label>
            <select id="inbox-assignee" name="responsavel" class="field field-select">
                {foreach $assignee_filters as $key => $label}
                <option value="{$key|escape}"{if $key == $assignee_filter} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <button type="submit" class="button button-secondary">Filtrar</button>
    </form>

    {if $rows}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Pedido</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Responsável</th>
                    <th scope="col">Prazo</th>
                    <th scope="col">Recebido</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$row->adminPath()|escape}" class="text-m-semibold">{$row->reference|escape}</a>
                        <br><span class="text-s-regular">{$row->title|escape}</span>
                        <br><span class="text-s-regular text-neutral-800">{$row->name|escape}</span>
                    </td>
                    <td>{$row->typeLabel()|escape}</td>
                    <td><span class="status-badge status-{$row->status|escape}">{$row->statusLabel()|escape}</span></td>
                    <td>{if $row->assignee_id && isset($assignees[$row->assignee_id])}{$assignees[$row->assignee_id]|escape}{else}—{/if}</td>
                    <td>{if $row->dueDate()}{Content->date value=$row->dueDate() format='date'}{if $row->isOverdue()}<br><strong class="text-s-regular">Prazo ultrapassado</strong>{/if}{else}—{/if}</td>
                    <td>{Content->date value=$row->created format='date'}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Não há pedidos com estes filtros.</p>
    {/if}
</div>
{/block}
