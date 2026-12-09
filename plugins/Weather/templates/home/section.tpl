{* The weather of the next days and the fire danger of today, in the side
   column of the home page ($section.weather, $section.days, and the place the
   data is from when the junta names it, $section.place_label). *}
<section aria-labelledby="home-weather" class="panel">
    <h2 id="home-weather" class="text-l-bold">Tempo{if $section.weather.place} <span class="text-s-regular text-neutral-800">· {$section.weather.place|escape}</span>{/if}</h2>
    {if $section.place_label}<p class="mt-8 text-s-regular text-neutral-800">Dados meteorológicos de {$section.place_label|escape}.</p>{/if}
    {if $section.days}
    <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
        {foreach $section.days as $day}
        <li><span class="font-semibold">{Content->date value=$day.date format='weekday'}</span>: {$day.min}° a {$day.max}°{if $day.description}, {$day.description|lower|escape}{/if}</li>
        {/foreach}
    </ul>
    {/if}
    {if $section.weather.fire}
    <p class="mt-16 text-m-regular"><span class="font-semibold">Perigo de incêndio hoje:</span> {$section.weather.fire.label|lower|escape}{if $section.weather.fire.burning_forbidden}. <span class="font-semibold">Queimas e queimadas proibidas.</span>{/if}</p>
    {/if}
    {if $section.weather.warnings}
    <p class="mt-8 text-m-regular">{if count($section.weather.warnings) == 1}1 aviso meteorológico{else}{count($section.weather.warnings)} avisos meteorológicos{/if} em vigor.</p>
    {/if}
    <p class="mt-16 text-s-regular"><a href="/tempo">Previsão e avisos</a> · Fonte: IPMA</p>
</section>
