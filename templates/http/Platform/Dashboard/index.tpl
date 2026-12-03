{* Dashboard of the platform administration: the state of the installation in
   four tiles (each a link to the matching list), the shortcuts, the latest
   freguesias and the latest activity. *}
{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-center justify-between gap-16">
        <div>
            <h1 class="text-2xl-bold">Painel</h1>
            <p class="mt-8 text-m-regular text-neutral-800">As freguesias desta instalação e o que mudou nelas.</p>
        </div>
        <a href="/plataforma/freguesias/nova" class="button">Nova freguesia</a>
    </div>

    <h2 class="sr-only">Resumo</h2>
    <ul class="mt-32 grid gap-16 md:grid-cols-2 xl:grid-cols-4 list-none">
        {foreach $tiles as $tile}
        <li>
            <a href="{$tile.url|escape}" class="stat-tile{if $tile.tone == 'attention'} stat-tile-attention{/if}">
                <span class="stat-value">{$tile.value}</span>
                <span class="stat-label">{$tile.label|escape}</span>
            </a>
        </li>
        {/foreach}
    </ul>

    <div class="mt-48 grid gap-32 xl:grid-cols-2">
        <section class="panel" aria-labelledby="recent-tenants">
            <div class="panel-head">
                <h2 id="recent-tenants" class="text-l-bold">Últimas freguesias criadas</h2>
                <a href="/plataforma/freguesias" class="text-s-semibold">Ver todas</a>
            </div>
            {if $recent_tenants}
            <ul class="list-none">
                {foreach $recent_tenants as $tenant}
                <li class="flex flex-wrap items-baseline justify-between gap-8 border-b-2 border-neutral-200 py-16 last:border-b-0">
                    <span>
                        <a href="/plataforma/freguesias/{$tenant->id}" class="text-m-semibold">{$tenant->name|escape}</a>
                        <br><span class="text-s-regular text-neutral-800">{$tenant->domain|escape}</span>
                    </span>
                    <span class="flex flex-wrap gap-8">
                        {if !$tenant->active}
                        <span class="status-badge status-rejected">Desativada</span>
                        {elseif !isset($counts[$tenant->id]) || $counts[$tenant->id].admins == 0}
                        <span class="status-badge status-waiting">Sem administrador</span>
                        {else}
                        <span class="status-badge status-done">Ativa</span>
                        {/if}
                    </span>
                </li>
                {/foreach}
            </ul>
            {else}
            <p class="text-m-regular text-neutral-800">Ainda não há freguesias. Comece por <a href="/plataforma/freguesias/nova">criar a primeira</a>.</p>
            {/if}
        </section>

        <section class="panel" aria-labelledby="recent-activity">
            <div class="panel-head">
                <h2 id="recent-activity" class="text-l-bold">Atividade recente</h2>
                <a href="/plataforma/auditoria" class="text-s-semibold">Ver a auditoria</a>
            </div>
            {include file='Platform/shared/_activity.tpl' activity=$activity show_tenant=true}
        </section>
    </div>
</div>
{/block}
