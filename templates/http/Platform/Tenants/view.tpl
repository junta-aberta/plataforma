{* Page of a freguesia: state and actions on top; then its data, its modules,
   its management accounts and its latest activity, each in a panel with the
   action that changes it. *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/plataforma/freguesias">← Freguesias</a></p>
    <div class="mt-16 flex flex-wrap items-start justify-between gap-16">
        <div>
            <h1 class="text-2xl-bold">{$tenant->name|escape}</h1>
            <p class="mt-8 flex flex-wrap items-center gap-16 text-m-regular">
                {if $tenant->active}
                <span class="status-badge status-done">Ativa</span>
                <a href="{$site_url|escape}" rel="noopener" target="_blank">Abrir o site<span class="sr-only"> (abre numa janela nova)</span> ↗</a>
                {else}
                <span class="status-badge status-rejected">Desativada</span>
                <span class="text-neutral-800">O site e a gestão não respondem.</span>
                {/if}
            </p>
        </div>
        <div class="flex flex-wrap gap-16">
            <a href="/plataforma/freguesias/{$tenant->id}/editar" class="button button-secondary">Editar dados</a>
            {if $tenant->active}
            <a href="/plataforma/freguesias/{$tenant->id}/estado" class="button button-secondary">Desativar</a>
            {else}
            <a href="/plataforma/freguesias/{$tenant->id}/estado" class="button">Ativar</a>
            {/if}
        </div>
    </div>
    {include file='shared/_flash.tpl'}

    {if $tenant->active && !$has_admin}
    <div class="mt-24 notice-box">
        <p class="text-m-semibold">Esta freguesia ainda não tem administrador da junta.</p>
        <p class="mt-8 text-m-regular">Sem ele, ninguém da junta pode criar contas, mudar os dados da freguesia nem tratar a informação legal.</p>
        <p class="mt-16"><a href="/plataforma/freguesias/{$tenant->id}/contas/nova" class="button">Convidar o administrador</a></p>
    </div>
    {/if}

    <div class="mt-32 grid gap-32 xl:grid-cols-2">
        <section class="panel" aria-labelledby="tenant-data">
            <div class="panel-head">
                <h2 id="tenant-data" class="text-l-bold">Dados</h2>
                <a href="/plataforma/freguesias/{$tenant->id}/editar" class="text-s-semibold">Editar<span class="sr-only"> os dados</span></a>
            </div>
            <dl class="data-list">
                <dt>Domínio</dt>
                <dd>{$tenant->domain|escape}</dd>
                <dt>Identificador</dt>
                <dd>{$tenant->slug|escape}</dd>
                <dt>Concelho</dt>
                <dd>{if $tenant->concelho}{$tenant->concelho|escape}{if $tenant->concelho_code} (código INE {$tenant->concelho_code|escape}){/if}{else}—{/if}</dd>
                <dt>Distrito</dt>
                <dd>{if $tenant->distrito}{$tenant->distrito|escape}{else}—{/if}</dd>
                <dt>Email</dt>
                <dd>{if $tenant->email}{$tenant->email|escape}{else}—{/if}</dd>
                <dt>Telefone</dt>
                <dd>{if $tenant->phone}{$tenant->phone|escape}{else}—{/if}</dd>
                <dt>Cores</dt>
                <dd>
                    <span class="color-swatch" style="background-color: {$tenant->primary_color|escape}"></span>{$tenant->primary_color|escape}
                    <span class="ml-16 color-swatch" style="background-color: {$tenant->secondary_color|escape}"></span>{$tenant->secondary_color|escape}
                </dd>
                <dt>Criada</dt>
                <dd>{Content->date value=$tenant->created format='date'}</dd>
            </dl>
            <p class="mt-16 text-s-regular text-neutral-800">O email, o telefone, a morada, o horário, as cores e o brasão são da junta: o administrador muda-os na gestão da freguesia.</p>
        </section>

        <section class="panel" aria-labelledby="tenant-features">
            <div class="panel-head">
                <h2 id="tenant-features" class="text-l-bold">Módulos <span class="text-m-regular text-neutral-800">({$enabled_features|count} de {$feature_total})</span></h2>
                <a href="/plataforma/freguesias/{$tenant->id}/modulos" class="text-s-semibold">Alterar<span class="sr-only"> os módulos</span></a>
            </div>
            {if $enabled_features}
            <ul class="tag-list">
                {foreach $enabled_features as $label}
                <li>{$label|escape}</li>
                {/foreach}
            </ul>
            {else}
            <p class="text-m-regular text-neutral-800">Nenhum módulo ativo: o site só tem a página inicial e a informação legal.</p>
            {/if}
        </section>

        <section class="panel xl:col-span-2" aria-labelledby="tenant-accounts">
            <div class="panel-head">
                <h2 id="tenant-accounts" class="text-l-bold">Contas de gestão</h2>
                <a href="/plataforma/freguesias/{$tenant->id}/contas/nova" class="text-s-semibold">Convidar uma conta</a>
            </div>
            {if $accounts}
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Nome</th>
                            <th scope="col">Email</th>
                            <th scope="col">Papel</th>
                            <th scope="col">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $accounts as $account}
                        <tr>
                            <td>{$account.name|escape}</td>
                            <td>{$account.email|escape}</td>
                            <td>{$account.role_label|escape}</td>
                            <td>
                                {if !$account.active}
                                <span class="status-badge status-rejected">Desativada</span>
                                {elseif !$account.password}
                                <span class="status-badge status-waiting">Convite por aceitar</span>
                                {else}
                                <span class="status-badge status-done">Ativa</span>
                                {/if}
                            </td>
                        </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
            <p class="mt-16 text-s-regular text-neutral-800">As permissões de acesso a dados sensíveis são dadas pelo administrador da junta, em «Utilizadores».</p>
            {else}
            <p class="text-m-regular text-neutral-800">Ainda não há contas de gestão.</p>
            {/if}
        </section>

        <section class="panel xl:col-span-2" aria-labelledby="tenant-activity">
            <div class="panel-head">
                <h2 id="tenant-activity" class="text-l-bold">Atividade recente</h2>
                <a href="/plataforma/auditoria?freguesia={$tenant->id}" class="text-s-semibold">Ver toda a auditoria<span class="sr-only"> desta freguesia</span></a>
            </div>
            {include file='Platform/shared/_activity.tpl' activity=$activity show_tenant=false}
        </section>
    </div>
</div>
{/block}
