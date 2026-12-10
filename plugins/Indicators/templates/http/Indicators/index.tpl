{* Public indicators: the figures of the inbox for the period (the last 12
   months or a year, links), by type, and the tables of the modules. Only
   counts and averages; tables with headings, no chart to read. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Indicadores</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Quantos pedidos chegaram à junta pelo site, quantos foram resolvidos e quanto tempo demorou a resposta. Os números são calculados automaticamente e não mostram quem pediu nem o quê.</p>
    </div>

    {if $years}
    <nav aria-label="Período dos indicadores" class="mt-24">
        <ul class="news-categories">
            <li><a href="/indicadores" class="news-category-chip"{if !$year} aria-current="page"{/if}>Últimos 12 meses</a></li>
            {foreach $years as $option}
            <li><a href="/indicadores?ano={$option}" class="news-category-chip"{if $year === $option} aria-current="page"{/if}>{$option}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}

    <section aria-labelledby="indicators-requests" class="mt-32">
        <h2 id="indicators-requests" class="text-xl-bold">{$period_label|escape}</h2>
        {if $summary.received}
        <dl class="indicators-figures mt-16">
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Pedidos recebidos</dt>
                <dd class="indicators-figure">{$summary.received}</dd>
            </div>
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Resolvidos</dt>
                <dd class="indicators-figure">{$summary.done}</dd>
                {if $summary.rejected || $summary.open}<dd class="mt-4 text-s-regular text-neutral-800">{if $summary.open}{$summary.open} em curso{/if}{if $summary.open && $summary.rejected}, {/if}{if $summary.rejected}{$summary.rejected} recusado{if $summary.rejected != 1}s{/if}{/if}</dd>{/if}
            </div>
            {if $answer_time}
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Tempo médio até à primeira resposta</dt>
                <dd class="indicators-figure">{$answer_time|escape}</dd>
            </div>
            {/if}
            {if $close_time}
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Tempo médio até à conclusão</dt>
                <dd class="indicators-figure">{$close_time|escape}</dd>
            </div>
            {/if}
            {if $on_time_percent !== null}
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Resolvidos dentro do prazo</dt>
                <dd class="indicators-figure">{$on_time_percent}%</dd>
                <dd class="mt-4 text-s-regular text-neutral-800">{$summary.onTime} de {$summary.withDeadline} com prazo</dd>
            </div>
            {/if}
        </dl>

        <div class="mt-32 overflow-x-auto">
            <table class="data-table">
                <caption class="text-l-bold">Por tipo de pedido</caption>
                <thead>
                    <tr>
                        <th scope="col">Tipo</th>
                        <th scope="col" class="numeric">Recebidos</th>
                        <th scope="col" class="numeric">Resolvidos</th>
                        <th scope="col" class="numeric">Recusados</th>
                        <th scope="col" class="numeric">Em curso</th>
                        <th scope="col">Tempo médio até à conclusão</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $summary.types as $type => $row}
                    <tr>
                        <th scope="row">{$row.label|escape}</th>
                        <td class="numeric">{$row.received}</td>
                        <td class="numeric">{$row.done}</td>
                        <td class="numeric">{$row.rejected}</td>
                        <td class="numeric">{$row.open}</td>
                        <td>{if $type_close_times[$type]}{$type_close_times[$type]|escape}{else}<span class="text-neutral-800">sem pedidos concluídos</span>{/if}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Neste período não chegou nenhum pedido à junta pelo site.</p>
        {/if}
    </section>

    {foreach $tables as $table}
    <section aria-labelledby="indicators-{$table.name|escape:'url'}" class="mt-48">
        <h2 id="indicators-{$table.name|escape:'url'}" class="text-xl-bold">{$table.title|escape}</h2>
        <div class="mt-16 overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        {foreach $table.columns as $index => $column}
                        <th scope="col"{if $index > 0} class="numeric"{/if}>{$column|escape}</th>
                        {/foreach}
                    </tr>
                </thead>
                <tbody>
                    {foreach $table.rows as $row}
                    <tr>
                        {foreach $row as $index => $value}
                        {if $index === 0}<th scope="row">{$value|escape}</th>{else}<td class="numeric">{$value|escape}</td>{/if}
                        {/foreach}
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </section>
    {/foreach}

    <section aria-labelledby="indicators-how" class="mt-48 max-w-prose">
        <h2 id="indicators-how" class="text-xl-bold">Como são contados</h2>
        <ul class="mt-16 text-m-regular list-disc pl-24 flex flex-col gap-8">
            <li>Contam os pedidos que chegaram à junta pelo site (contacto, ocorrências, pedidos de serviços e candidaturas), no período em que foram recebidos. Um pedido que ficou por confirmar não chegou à junta e não conta.</li>
            <li>A primeira resposta é a primeira mensagem da junta ou a primeira mudança de estado do pedido. Os tempos são em dias de calendário, desde a receção.</li>
            <li>Os pedidos tratados ao balcão ou por telefone não estão aqui.</li>
        </ul>
    </section>
</div>
{/block}
