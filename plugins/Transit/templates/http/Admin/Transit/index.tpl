{* Next buses and trains, management: the networks (form), the state of each
   network's import with "Atualizar agora", the chosen stops (Retirar) and
   the search of the stops of all the networks (a plain GET form; Escolher is
   a plain POST form with the token). Several stops have the same name: each
   shows its network, its code, its lines and a map link. *}
{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Próximos autocarros e comboios</h1>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O site mostra as partidas que faltam hoje nas paragens e estações que escolher, pelos horários publicados das redes. Os horários são atualizados todos os dias, sem trabalho da junta.</p>

    <div class="mt-24">
        {Form->open form='Transit.TransitSettings/Main'}
            <div class="admin-form-fields">
                {Form->field name='networks'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                </div>
            </div>
        {Form->close}
    </div>

    {if $networks}
    <section aria-labelledby="transit-state" class="mt-32">
        <h2 id="transit-state" class="text-xl-bold">Horários</h2>
        {foreach $networks as $key => $network}
        <div class="mt-16 max-w-prose">
            <h3 class="text-l-bold">{$network.label|escape}</h3>
            {if $network.state.imported_at}
            <p class="mt-8 text-m-regular">{$stop_counts[$key]} paragens na rede {$network.label|escape}.{if $network.state.valid_until} Horários em vigor até {Content->date value=$network.state.valid_until}.{/if} Atualizados a {Content->date value=$network.state.imported_at format='datetime'}.</p>
            {/if}
            {if $network.state.error}
            <div class="field-warning mt-8">
                <p>A última atualização falhou{if $network.state.error_at} ({Content->date value=$network.state.error_at format='datetime'}){/if}: {$network.state.error|escape}</p>
                <p class="mt-8">{if $network.state.imported_at}O site continua a mostrar os horários da atualização anterior.{else}O site não mostra os horários desta rede até a atualização funcionar.{/if}</p>
            </div>
            {/if}
            <p class="mt-8 text-s-regular text-neutral-800">Fonte: <a href="{$network.sourceUrl|escape}">{$network.source|escape}</a>, licença <a href="{$network.licenceUrl|escape}">{$network.licence|escape}</a>. O site indica a fonte junto aos horários.</p>
        </div>
        {/foreach}
        <form method="post" action="/gestao/autocarros/atualizar" class="mt-16">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <button type="submit" class="button button-secondary">Atualizar agora</button>
        </form>
    </section>

    <section aria-labelledby="transit-chosen" class="mt-32">
        <h2 id="transit-chosen" class="text-xl-bold">Paragens no site ({$chosen_count} de {$max_stops})</h2>
        {if $chosen}
        <p class="mt-8 max-w-prose text-m-regular">A paragem principal tem o próximo autocarro na barra do topo de todas as páginas. Sem nenhuma marcada, a barra mostra a próxima partida de todas as paragens.</p>
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th scope="col">Paragem</th><th scope="col">Rede</th><th scope="col">Código</th><th scope="col">Linhas</th><th scope="col">Mapa</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                <tbody>
                    {foreach $chosen as $stop}
                    <tr>
                        <td>{$stop->name|escape}{if $stop->main} <span class="status-badge">Principal</span>{/if}{if $stop->missing}<br><span class="text-s-regular">Já não está na rede: retire-a.</span>{/if}</td>
                        <td>{$network_labels[$stop->network]|default:$stop->network|escape}{if $stop->mode === 'rail'}<br><span class="text-s-regular">Estação de comboios</span>{/if}</td>
                        <td>{$stop->stop_code|escape}</td>
                        <td>{$stop->routes|default:'—'|escape}</td>
                        <td>{if $stop->latitude !== null}<a href="https://www.openstreetmap.org/?mlat={$stop->latitude|escape:'url'}&amp;mlon={$stop->longitude|escape:'url'}#map=18/{$stop->latitude|escape:'url'}/{$stop->longitude|escape:'url'}" target="_blank" rel="noopener">Ver no mapa<span class="sr-only"> {$stop->name|escape} (abre noutro separador)</span></a>{/if}</td>
                        <td><div class="flex flex-wrap gap-16">
                            {if !$stop->main && !$stop->missing}
                            <form method="post" action="/gestao/autocarros/paragens/{$stop->id}/principal">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <button type="submit" class="admin-link-button">Tornar principal<span class="sr-only"> {$stop->name|escape}</span></button>
                            </form>
                            {/if}
                            <form method="post" action="/gestao/autocarros/paragens/{$stop->id}/retirar">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <button type="submit" class="admin-link-button">Retirar<span class="sr-only"> {$stop->name|escape}</span></button>
                            </form>
                            </div>
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 text-m-regular">Ainda não escolheu nenhuma paragem: procure-as abaixo.</p>
        {/if}
    </section>

    <section aria-labelledby="transit-search" class="mt-32">
        <h2 id="transit-search" class="text-xl-bold">Procurar paragens e estações</h2>
        <form method="get" action="/gestao/autocarros" class="mt-16 flex flex-wrap items-end gap-16" role="search" aria-label="Procurar paragens">
            <div class="field-group">
                <label for="transit-search-text" class="field-label">Nome da paragem, código ou linha</label>
                <input type="search" id="transit-search-text" name="procurar" value="{$search|escape}" class="field">
            </div>
            <button type="submit" class="button button-secondary">Procurar</button>
        </form>
        {if $search !== ''}
        {if $found}
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th scope="col">Paragem</th><th scope="col">Rede</th><th scope="col">Código</th><th scope="col">Linhas</th><th scope="col">Mapa</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                <tbody>
                    {foreach $found as $stop}
                    <tr>
                        <td>{$stop->name|escape}</td>
                        <td>{$network_labels[$stop->network]|default:$stop->network|escape}{if $stop->mode === 'rail'}<br><span class="text-s-regular">Estação de comboios</span>{/if}</td>
                        <td>{$stop->stop_code|escape}</td>
                        <td>{$stop->routes|default:'—'|escape}</td>
                        <td>{if $stop->latitude !== null}<a href="https://www.openstreetmap.org/?mlat={$stop->latitude|escape:'url'}&amp;mlon={$stop->longitude|escape:'url'}#map=18/{$stop->latitude|escape:'url'}/{$stop->longitude|escape:'url'}" target="_blank" rel="noopener">Ver no mapa<span class="sr-only"> {$stop->name|escape} (abre noutro separador)</span></a>{/if}</td>
                        <td>
                            <form method="post" action="/gestao/autocarros/paragens/{$stop->id}/escolher">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <button type="submit" class="admin-link-button">Escolher<span class="sr-only"> {$stop->name|escape}, {$stop->stop_code|escape}</span></button>
                            </form>
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-16 text-m-regular">Nenhuma paragem encontrada com «{$search|escape}».</p>
        {/if}
        {/if}
    </section>
    {/if}
</div>
{/block}
