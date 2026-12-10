{* The next buses and trains at the stops chosen by the junta, from the
   published schedules (Transit\Service\NextBuses): one box per stop with the
   departures left today (the first at once, the others behind «Ver todas»,
   the last of the day in sight), with the source and the licence of each
   network. Without a schedule ahead, says so. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">{$page_title|escape}</h1>
        <p class="mt-8 text-m-regular text-neutral-800">As partidas que faltam hoje nas paragens da freguesia, pelos horários publicados. {if $has_buses}Não são em tempo real: o autocarro pode passar mais cedo ou mais tarde.{else}Não são em tempo real: o comboio pode atrasar-se.{/if}</p>
    </div>

    {if $stops}
    <div class="mt-32 grid gap-24 md:grid-cols-2">
        {foreach $stops as $index => $stop}
        <section aria-labelledby="transit-stop-{$index}" class="panel">
            <h2 id="transit-stop-{$index}" class="text-l-bold">{$stop.name|escape}</h2>
            <p class="mt-4 text-s-regular text-neutral-800">{if $stop.mode === 'rail'}Estação · {$stop.network|escape}{elseif $stop.routes}Linhas {$stop.routes|escape}{/if}</p>
            {if $stop.departures}
            <div class="mt-16 overflow-x-auto">
                {include file="file:`$smarty.current_dir`/_departures.tpl" departures=$stop.departures mode=$stop.mode caption="Próximas partidas em `$stop.name`"}
            </div>
            {if $stop.more}
            <details class="mt-16">
                <summary class="text-m-semibold">Ver todas as partidas de hoje ({count($stop.departures) + count($stop.more)})</summary>
                <div class="mt-8 overflow-x-auto">
                    {include file="file:`$smarty.current_dir`/_departures.tpl" departures=$stop.more mode=$stop.mode caption="Outras partidas de hoje em `$stop.name`"}
                </div>
            </details>
            <p class="mt-16 text-m-regular">Última partida hoje: <time datetime="{$stop.last.iso|escape}" class="font-semibold">{$stop.last.time|escape}</time>, {if $stop.mode === 'rail'}{$stop.last.train|escape}{else}linha {$stop.last.route|escape}{/if}{if $stop.last.circular}, {if $stop.last.headsign}{$stop.last.headsign|escape}{else}circular{/if}{elseif $stop.last.headsign}, para {$stop.last.headsign|escape}{/if}.</p>
            {/if}
            {elseif $stop.next}
            <p class="mt-16 text-m-regular">Hoje já não há partidas. A próxima é {if $stop.next.day}{$stop.next.day|escape}, {/if}às <time datetime="{$stop.next.iso|escape}">{$stop.next.time|escape}</time>, {if $stop.mode === 'rail'}{$stop.next.train|escape}{else}linha {$stop.next.route|escape}{/if}{if $stop.next.circular}, {if $stop.next.headsign}{$stop.next.headsign|escape}{else}circular{/if}{elseif $stop.next.headsign}, para {$stop.next.headsign|escape}{/if}.</p>
            {else}
            <p class="mt-16 text-m-regular">Não há partidas nos próximos dias.</p>
            {/if}
        </section>
        {/foreach}
    </div>
    {foreach $sources as $source}
    <p class="{if $source@first}mt-32{else}mt-8{/if} max-w-prose text-s-regular text-neutral-800">Horários da rede {$source.label|escape}{if $source.valid_until}, em vigor até {Content->date value=$source.valid_until}{/if}. Fonte: <a href="{$source.sourceUrl|escape}">{$source.source|escape}</a>, licença <a href="{$source.licenceUrl|escape}">{$source.licence|escape}</a>.{if $source.imported_at} Atualizados a {Content->date value=$source.imported_at format='datetime'}.{/if}</p>
    {/foreach}
    <p class="mt-8 max-w-prose text-s-regular text-neutral-800">Só as paragens escolhidas pela junta.</p>
    {else}
    <p class="mt-32 max-w-prose text-m-regular">Os horários não estão disponíveis de momento.</p>
    {/if}
</div>
{/block}
