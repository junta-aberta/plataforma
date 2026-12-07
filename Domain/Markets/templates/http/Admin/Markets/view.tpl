{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/feiras">← Feiras e mercados</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">{$market->name|escape}</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/feiras/{$market->id}/editar" class="button button-secondary">Editar</a>
            <a href="/gestao/feiras/{$market->id}/apagar" class="button button-secondary">Apagar</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 text-m-regular text-neutral-800">{if $market->published}Visível no site: <a href="/feiras/{$market->slug|escape}">/feiras/{$market->slug|escape}</a>{else}Escondida do site{/if} · Candidaturas {if $market->applications_open}abertas{if $market->applications_until} até {Content->date value=$market->applications_until format='date'}{/if}{else}fechadas{/if}</p>

    <section aria-labelledby="market-dates" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="market-dates" class="text-xl-bold">Datas</h2>
            <a href="/gestao/feiras/{$market->id}/datas/nova" class="button button-secondary">Nova data</a>
        </div>
        {if $dates}
        <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
            {foreach $dates as $date}
            <li>{Content->period start=$date->starts_at end=$date->ends_at}{if $date->notes} — {$date->notes|escape}{/if} · <a href="/gestao/feiras/datas/{$date->id}/editar">Editar</a> · <a href="/gestao/feiras/datas/{$date->id}/apagar">Apagar</a></li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Sem datas. As datas aparecem no site e em «Próximos dias na freguesia».</p>
        {/if}
    </section>

    <section aria-labelledby="market-stalls" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="market-stalls" class="text-xl-bold">Bancas</h2>
            <a href="/gestao/feiras/{$market->id}/bancas/novas" class="button button-secondary">Acrescentar bancas</a>
        </div>
        {if $stalls}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Bancas</caption>
                <thead>
                    <tr>
                        <th scope="col">Banca</th>
                        <th scope="col">Descrição</th>
                        <th scope="col">Feirante</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $stalls as $stall}
                    <tr>
                        <td>
                            <span class="admin-list-title">{$stall->code|escape}</span>
                            {if !isset($vendors[$stall->id])}
                            <span class="admin-row-actions">
                                <a href="/gestao/feiras/bancas/{$stall->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> a banca {$stall->code|escape}</span></a>
                            </span>
                            {/if}
                        </td>
                        <td data-label="Descrição">{$stall->description|escape}</td>
                        <td data-label="Feirante">{if isset($vendors[$stall->id])}<a href="/gestao/feiras/candidaturas/{$vendors[$stall->id]->id}">{$vendors[$stall->id]->name|escape}</a>{else}<span class="admin-tag admin-tag-published">Livre</span>{/if}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Sem bancas. Acrescente-as para as atribuir às candidaturas aceites.</p>
        {/if}
    </section>

    <section aria-labelledby="market-applications" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="market-applications" class="text-xl-bold">Candidaturas</h2>
            <a href="/gestao/feiras/{$market->id}/aviso" class="button button-secondary">Aviso aos feirantes</a>
        </div>
        {if $applications}
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">N.º</th>
                        <th scope="col">Feirante</th>
                        <th scope="col">O que vende</th>
                        <th scope="col">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $applications as $application}
                    <tr>
                        <td><a href="/gestao/feiras/candidaturas/{$application->id}">{$application->number}</a></td>
                        <td>{$application->name|escape}{if $application->business_name}<br><span class="text-s-regular">{$application->business_name|escape}</span>{/if}</td>
                        <td>{$application->productLabel()|escape}</td>
                        <td>{if $inbox_items[$application->id]}<span class="status-badge status-{$inbox_items[$application->id]->status|escape}">{$inbox_items[$application->id]->statusLabel()|escape}</span>{/if}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Ainda não há candidaturas confirmadas.</p>
        {/if}
    </section>
</div>
{/block}
