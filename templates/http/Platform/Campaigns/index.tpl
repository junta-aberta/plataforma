{* Visits that came from a campaign (?utm_source=…, a flyer's QR code), in
   every freguesia: per freguesia and source, per day (last days) and the
   latest ones, with the time. The days are local dates: shown from noon UTC,
   which is the same day in the display timezone. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Campanhas</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As visitas que chegam a uma freguesia com <code>?utm_source=…</code> no endereço (por exemplo, o código QR de um flyer: <code>?utm_source=flyer-v1</code>). Fica registada a freguesia, a origem e a hora da visita; nada mais (nem o IP nem o browser). Os robôs não contam. A visita segue logo para o endereço sem os parâmetros.</p>

    {if !$report.sources}
    <p class="mt-32 text-m-regular">Ainda não há visitas de campanhas.</p>
    {else}
    <section class="mt-32" aria-labelledby="campaign-sources">
        <h2 id="campaign-sources" class="text-l-bold">Por origem</h2>
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Freguesia</th>
                        <th scope="col">Origem</th>
                        <th scope="col">Total</th>
                        <th scope="col">Últimos 7 dias</th>
                        <th scope="col">Últimos 30 dias</th>
                        <th scope="col">Primeira visita</th>
                        <th scope="col">Última visita</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $report.sources as $row}
                    <tr>
                        <td><a href="/freguesias/{$row.tenant_id}">{$row.tenant|escape}</a></td>
                        <td><code>{$row.source|escape}</code></td>
                        <td>{$row.total}</td>
                        <td>{$row.last7}</td>
                        <td>{$row.last30}</td>
                        <td class="whitespace-nowrap"><time datetime="{Content->isoDate value=$row.first}">{Content->date value=$row.first format='datetime'}</time></td>
                        <td class="whitespace-nowrap"><time datetime="{Content->isoDate value=$row.last}">{Content->date value=$row.last format='datetime'}</time></td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-48" aria-labelledby="campaign-days">
        <h2 id="campaign-days" class="text-l-bold">Por dia, nos últimos {$report_days} dias</h2>
        {if $report.days}
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Dia</th>
                        {foreach $report.columns as $column}
                        <th scope="col">{$column|escape}</th>
                        {/foreach}
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $report.days as $day}
                    <tr>
                        <td class="whitespace-nowrap"><time datetime="{$day.date|escape}">{Content->date value="`$day.date` 12:00:00" format='date'}</time></td>
                        {foreach $report.columns as $column}
                        <td>{$day.counts[$column]|default:0}</td>
                        {/foreach}
                        <td>{$day.total}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-16 text-m-regular">Nenhuma visita nos últimos {$report_days} dias.</p>
        {/if}
    </section>

    <section class="mt-48" aria-labelledby="campaign-latest">
        <h2 id="campaign-latest" class="text-l-bold">Últimas {$report_latest} visitas</h2>
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Hora</th>
                        <th scope="col">Freguesia</th>
                        <th scope="col">Origem</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $report.latest as $visit}
                    <tr>
                        <td class="whitespace-nowrap"><time datetime="{Content->isoDate value=$visit.visited_at}">{Content->date value=$visit.visited_at format='datetime'}</time></td>
                        <td><a href="/freguesias/{$visit.tenant_id}">{$visit.tenant|escape}</a></td>
                        <td><code>{$visit.source|escape}</code></td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </section>
    {/if}
</div>
{/block}
