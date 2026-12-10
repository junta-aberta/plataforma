{* The next buses at the stops chosen by the junta, from the published
   schedule (Transit\Service\NextBuses), with the source and the licence the
   feed asks to cite. Without a schedule ahead, says so. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Próximos autocarros</h1>
        <p class="mt-8 text-m-regular text-neutral-800">As próximas partidas nas paragens da freguesia, pelos horários publicados. Não são em tempo real: o autocarro pode passar mais cedo ou mais tarde.</p>
    </div>

    {if $stops}
    <div class="mt-32 grid gap-24 md:grid-cols-2">
        {foreach $stops as $index => $stop}
        <section aria-labelledby="transit-stop-{$index}" class="panel">
            <h2 id="transit-stop-{$index}" class="text-l-bold">{$stop.name|escape}</h2>
            {if $stop.routes}<p class="mt-4 text-s-regular text-neutral-800">Linhas {$stop.routes|escape}</p>{/if}
            {if $stop.departures}
            <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
                {foreach $stop.departures as $departure}
                <li><time datetime="{$departure.iso|escape}" class="font-semibold">{if $departure.day}{$departure.day|escape}, {/if}{$departure.time|escape}</time> · linha {$departure.route|escape}{if $departure.circular}, {if $departure.headsign}{$departure.headsign|escape}{else}circular{/if}{elseif $departure.headsign}, para {$departure.headsign|escape}{/if}</li>
                {/foreach}
            </ul>
            {elseif $stop.next}
            <p class="mt-16 text-m-regular">Nas próximas horas não há partidas. A próxima é {if $stop.next.day}{$stop.next.day|escape}, {/if}às <time datetime="{$stop.next.iso|escape}">{$stop.next.time|escape}</time>, linha {$stop.next.route|escape}{if $stop.next.circular}, {if $stop.next.headsign}{$stop.next.headsign|escape}{else}circular{/if}{elseif $stop.next.headsign}, para {$stop.next.headsign|escape}{/if}.</p>
            {else}
            <p class="mt-16 text-m-regular">Não há partidas nos próximos dias.</p>
            {/if}
        </section>
        {/foreach}
    </div>
    {if $source}
    <p class="mt-32 max-w-prose text-s-regular text-neutral-800">Horários da rede {$source.label|escape}{if $source.valid_until}, em vigor até {Content->date value=$source.valid_until}{/if}. Fonte: <a href="{$source.sourceUrl|escape}">{$source.source|escape}</a>, licença <a href="{$source.licenceUrl|escape}">{$source.licence|escape}</a>; só as paragens escolhidas pela junta.{if $source.imported_at} Atualizados a {Content->date value=$source.imported_at format='datetime'}.{/if}</p>
    {/if}
    {else}
    <p class="mt-32 max-w-prose text-m-regular">Os horários dos autocarros não estão disponíveis de momento.</p>
    {/if}
</div>
{/block}
