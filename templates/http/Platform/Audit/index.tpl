{* The audit_log: filters by freguesia and by group of actions (GET), the
   table (latest first) and pagination. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Auditoria</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Tudo o que fica registado: entradas, contas, papéis e permissões, alterações às freguesias e cada acesso da plataforma aos dados de uma freguesia. Os acessos de leitura (um por cada página vista aqui) só aparecem em «Tudo» ou em «Acessos globais aos dados».</p>

    <form method="get" action="/plataforma/auditoria" class="mt-24 flex flex-wrap items-end gap-16">
        <div class="field-group">
            <label for="audit-tenant" class="field-label">Freguesia</label>
            <select id="audit-tenant" name="freguesia" class="field field-select">
                <option value="">Todas</option>
                <option value="plataforma"{if $tenant_filter == 'plataforma'} selected{/if}>Só a plataforma</option>
                {foreach $tenant_options as $key => $label}
                <option value="{$key|escape}"{if $key == $tenant_filter} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="field-group">
            <label for="audit-group" class="field-label">Tipo</label>
            <select id="audit-group" name="tipo" class="field field-select">
                <option value="">Todos, sem os acessos de leitura</option>
                {foreach $group_options as $key => $label}
                <option value="{$key|escape}"{if $key == $group_filter} selected{/if}>{$label|escape}</option>
                {/foreach}
                <option value="tudo"{if $group_filter == 'tudo'} selected{/if}>Tudo, com os acessos de leitura</option>
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-16">
            <button type="submit" class="button button-secondary">Filtrar</button>
            {if $filtered}<a href="/plataforma/auditoria" class="text-s-semibold">Limpar</a>{/if}
        </div>
    </form>

    {if $entries}
    <div class="mt-32 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Data</th>
                    <th scope="col">Freguesia</th>
                    <th scope="col">Ação</th>
                    <th scope="col">Quem</th>
                    <th scope="col">Descrição</th>
                </tr>
            </thead>
            <tbody>
                {foreach $entries as $entry}
                <tr>
                    <td class="whitespace-nowrap"><time datetime="{Content->isoDate value=$entry.created}">{Content->date value=$entry.created format='datetime'}</time></td>
                    <td>{if $entry.tenant_id}<a href="/plataforma/freguesias/{$entry.tenant_id}">{$entry.tenant|escape}</a>{else}{$entry.tenant|escape}{/if}</td>
                    <td>
                        {$entry.label|escape}
                        {if $entry.success === false}<br><span class="status-badge status-rejected">Falhou</span>{/if}
                    </td>
                    <td>{$entry.actor|escape}</td>
                    <td>
                        {$entry.reason|escape}
                        {if $entry.error}<br><span class="text-s-regular text-neutral-800">{$entry.error|escape}</span>{/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">{if $filtered}Não há registos com estes filtros.{else}Ainda não há registos.{/if}</p>
    {/if}
</div>
{/block}
