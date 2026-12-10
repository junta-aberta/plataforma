{* The next buses at the stops chosen by the junta, in the side column of the
   home page ($section.departures, with the stop). *}
<section aria-labelledby="home-transit" class="panel">
    <h2 id="home-transit" class="text-l-bold">Próximos autocarros</h2>
    <ul class="mt-16 flex flex-col gap-12 list-none text-m-regular">
        {foreach $section.departures as $departure}
        <li>
            <p><time datetime="{$departure.iso|escape}" class="font-semibold">{if $departure.day}{$departure.day|escape}, {/if}{$departure.time|escape}</time> · linha {$departure.route|escape}</p>
            <p class="text-s-regular text-neutral-800">{$departure.stop|escape}{if $departure.circular}, {if $departure.headsign}{$departure.headsign|escape}{else}circular{/if}{elseif $departure.headsign}, para {$departure.headsign|escape}{/if}</p>
        </li>
        {/foreach}
    </ul>
    <p class="mt-16 text-s-regular">Horários previstos, não em tempo real. <a href="/autocarros">Ver todas as paragens</a></p>
</section>
