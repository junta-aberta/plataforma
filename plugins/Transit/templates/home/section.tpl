{* The next departures left today at the stops chosen by the junta, in the
   side column of the home page ($section.departures, with the stop;
   $section.title says buses, trains or both). *}
<section aria-labelledby="home-transit" class="panel">
    <h2 id="home-transit" class="text-l-bold">{$section.title|escape}</h2>
    <ul class="mt-16 flex flex-col gap-12 list-none text-m-regular">
        {foreach $section.departures as $departure}
        <li data-departure="{$departure.iso|escape}">
            <p><time datetime="{$departure.iso|escape}" data-relative="{$departure.relative_minutes}" data-time="{$departure.time|escape}" class="font-semibold">{if $departure.relative}{$departure.relative|escape}{else}{$departure.time|escape}{/if}</time> · {if $departure.mode === 'rail'}{$departure.train|escape}{else}linha {$departure.route|escape}{/if}</p>
            <p class="text-s-regular text-neutral-800">{$departure.stop|escape}{if $departure.circular}, {if $departure.headsign}{$departure.headsign|escape}{else}circular{/if}{elseif $departure.headsign}, para {$departure.headsign|escape}{/if}</p>
        </li>
        {/foreach}
    </ul>
    <p class="mt-16 text-s-regular">Horários previstos, não em tempo real. <a href="/autocarros">Ver todas as paragens</a></p>
</section>
