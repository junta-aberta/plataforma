{block name='content'}
<div class="flex flex-col gap-16">
    <div>
        <h1 class="admin-page-title">Pedidos</h1>
        <p class="admin-page-lead max-w-prose">Tudo o que chegou à junta: mensagens de contacto, ocorrências e pedidos de serviços. Os que estão por resolver aparecem por ordem de prazo.</p>
    </div>
    {include file='shared/_flash.tpl'}

    {if $summary.open}
    <ul class="admin-summary" aria-label="Resumo dos pedidos por resolver">
        {if $summary.late}<li><span class="admin-tag admin-tag-late">{include file='shared/_icon.tpl' name='alert' size=18}{if $summary.late == 1}1 pedido atrasado{else}{$summary.late} pedidos atrasados{/if}</span></li>{/if}
        {if $summary.soon}<li><span class="admin-tag admin-tag-soon">{include file='shared/_icon.tpl' name='clock' size=18}{if $summary.soon == 1}1 vence até amanhã{else}{$summary.soon} vencem até amanhã{/if}</span></li>{/if}
        <li><span class="admin-tag">{$summary.open} por resolver</span></li>
    </ul>
    {/if}

    <div class="admin-box admin-filters">
        {if count($type_chips) > 2}
        <nav aria-labelledby="inbox-type-label">
            <p id="inbox-type-label" class="field-label">Tipo</p>
            <ul class="admin-chips">
                {foreach $type_chips as $chip}
                <li><a href="{$chip.url|escape}" class="admin-chip"{if $chip.current} aria-current="true"{/if}>{$chip.label|escape} ({$chip.count})</a></li>
                {/foreach}
            </ul>
        </nav>
        {/if}
        <form method="get" action="/gestao/pedidos" class="flex flex-wrap items-end gap-16">
            {if $type_filter}<input type="hidden" name="tipo" value="{$type_filter|escape}">{/if}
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
            <div class="field-group">
                <label for="inbox-search" class="field-label">Pesquisar</label>
                <input type="search" id="inbox-search" name="q" value="{$search|escape}" class="field" aria-describedby="inbox-search-description">
                <span id="inbox-search-description" class="sr-only">Nome, assunto ou número do pedido</span>
            </div>
            <button type="submit" class="button button-secondary">Filtrar</button>
        </form>
    </div>

    {if $rows}
    <div class="admin-box admin-list">
        <table>
            <caption class="sr-only">Pedidos{if $status_filter == 'abertos'}, por ordem de prazo{/if}</caption>
            <thead>
                <tr>
                    <th scope="col">Pedido</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Responsável</th>
                    <th scope="col"{if $status_filter == 'abertos'} aria-sort="ascending"{/if}>Prazo</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$deadline = $row->deadline()}
                <tr{if $deadline.state === 'late' || $deadline.state === 'soon'} class="is-{$deadline.state}"{/if}>
                    <td>
                        <a href="{$row->adminPath()|escape}" class="admin-list-title">{$row->title|escape}</a>
                        <span class="admin-list-meta">{$row->reference|escape} · {$row->name|escape} · recebido a {Content->date value=$row->created format='date'}</span>
                    </td>
                    <td data-label="Tipo">{$row->typeLabel()|escape}</td>
                    <td><span class="status-badge status-{$row->status|escape}">{$row->statusLabel()|escape}</span></td>
                    <td data-label="Responsável">
                        {if $row->assignee_id && isset($assignees[$row->assignee_id])}
                        <span class="admin-user"><span class="admin-avatar admin-avatar-small" aria-hidden="true">{$assignee_initials[$row->assignee_id]|escape}</span>{if $row->assignee_id == $user_id}{$assignees[$row->assignee_id]|escape} (eu){else}{$assignees[$row->assignee_id]|escape}{/if}</span>
                        {else}
                        <span class="admin-muted">Ninguém</span>
                        {if $row->isOpen()}
                        <form method="post" action="/gestao/pedidos/{$row->id}/atribuir-a-mim" class="inline">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <input type="hidden" name="voltar" value="{$return_query|escape}">
                            <button type="submit" class="admin-link-button">Atribuir a mim<span class="sr-only"> o pedido «{$row->title|escape}»</span></button>
                        </form>
                        {/if}
                        {/if}
                    </td>
                    <td class="admin-cell-first">
                        <span class="admin-tag admin-tag-{$deadline.state}">{$deadline.label|escape}</span>
                        {if $row->dueDate()}<span class="admin-list-meta">{if $deadline.state === 'closed'}prazo era {/if}{Content->date value=$row->dueDate() format='date'}</span>{/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="admin-muted">Não há pedidos com estes filtros.</p>
    {/if}
</div>
{/block}
