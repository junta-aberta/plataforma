{* List of the freguesias: search and state filter (GET), the table with the
   counts and the state of each one, pagination. *}
{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Freguesias</h1>
        <a href="/plataforma/freguesias/nova" class="button">Nova freguesia</a>
    </div>
    {include file='shared/_flash.tpl'}

    <form method="get" action="/plataforma/freguesias" role="search" class="mt-24 flex flex-wrap items-end gap-16">
        <div class="field-group">
            <label for="tenant-search" class="field-label">Nome, domínio ou concelho</label>
            <input type="search" id="tenant-search" name="q" value="{$search|escape}" class="field">
        </div>
        <div class="field-group">
            <label for="tenant-state" class="field-label">Estado</label>
            <select id="tenant-state" name="estado" class="field field-select">
                {foreach $states as $key => $label}
                <option value="{$key|escape}"{if $key == $state} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-16">
            <button type="submit" class="button button-secondary">Filtrar</button>
            {if $filtered}<a href="/plataforma/freguesias" class="text-s-semibold">Limpar</a>{/if}
        </div>
    </form>

    <p class="mt-16 text-s-regular text-neutral-800" role="status">
        {if $pagination.total == 1}1 freguesia{else}{$pagination.total} freguesias{/if}{if $filtered} encontradas{/if}.
    </p>

    {if $tenants}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Freguesia</th>
                    <th scope="col">Site</th>
                    <th scope="col">Módulos</th>
                    <th scope="col">Contas de gestão</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $tenants as $tenant}
                {if isset($counts[$tenant->id])}{$count = $counts[$tenant->id]}{else}{$count = ['features' => 0, 'accounts' => 0, 'admins' => 0]}{/if}
                <tr>
                    <td>
                        <a href="/plataforma/freguesias/{$tenant->id}" class="text-m-semibold">{$tenant->name|escape}</a>
                        {if $tenant->concelho || $tenant->distrito}<br><span class="text-s-regular text-neutral-800">{$tenant->concelho|escape}{if $tenant->concelho && $tenant->distrito}, {/if}{$tenant->distrito|escape}</span>{/if}
                    </td>
                    <td><span class="text-s-regular">{$tenant->domain|escape}</span></td>
                    <td>{$count.features} de {$feature_total}</td>
                    <td>{$count.accounts}{if $count.admins == 0}<br><span class="text-s-regular">sem administrador</span>{/if}</td>
                    <td>
                        {if !$tenant->active}
                        <span class="status-badge status-rejected">Desativada</span>
                        {elseif $count.admins == 0}
                        <span class="status-badge status-waiting">Sem administrador</span>
                        {else}
                        <span class="status-badge status-done">Ativa</span>
                        {/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {elseif $filtered}
    <p class="mt-24 text-m-regular text-neutral-800">Nenhuma freguesia corresponde aos filtros. <a href="/plataforma/freguesias">Ver todas</a>.</p>
    {else}
    <div class="mt-24 panel">
        <p class="text-m-regular">Ainda não há freguesias nesta instalação.</p>
        <p class="mt-16"><a href="/plataforma/freguesias/nova" class="button">Criar a primeira freguesia</a></p>
    </div>
    {/if}
</div>
{/block}
