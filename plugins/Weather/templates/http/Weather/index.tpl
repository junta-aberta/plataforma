{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Tempo e avisos</h1>
        <p class="mt-8 text-m-regular text-neutral-800">A previsão do tempo, os avisos meteorológicos e o perigo de incêndio rural do concelho, publicados pelo IPMA.</p>
        {if $place_label}<p class="mt-8 text-m-semibold">Dados meteorológicos de {$place_label|escape}.</p>{/if}
    </div>
    {if $weather}
    {if $weather.current|default:null}
    {* The temperature now (the bar «agora» links here): the nearest station
       that measured it, and when. *}
    <section aria-labelledby="weather-now" class="mt-32 max-w-prose">
        <h2 id="weather-now" class="text-xl-bold">Agora</h2>
        <p class="mt-8"><span class="text-2xl-bold">{$weather.current.temperature|string_format:'%.1f'|replace:'.':','} °C</span></p>
        <p class="mt-8 text-m-regular text-neutral-800">Medido na estação {$weather.current.station|escape} do IPMA, às <time datetime="{Content->isoDate value=$weather.current.observed_at}">{Content->date value=$weather.current.observed_at format='hour'}</time>.</p>
    </section>
    {/if}
    <section aria-labelledby="weather-fire" class="mt-32 max-w-prose">
        <h2 id="weather-fire" class="text-xl-bold">Perigo de incêndio rural</h2>
        {if $weather.fire || $weather.fire_tomorrow}
        <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
            {if $weather.fire}<dt class="font-semibold">Hoje</dt><dd>{$weather.fire.label|escape}</dd>{/if}
            {if $weather.fire_tomorrow}<dt class="font-semibold">Amanhã</dt><dd>{$weather.fire_tomorrow.label|escape}</dd>{/if}
        </dl>
        {$burning_forbidden = ($weather.fire && $weather.fire.burning_forbidden) || ($weather.fire_tomorrow && $weather.fire_tomorrow.burning_forbidden)}
        {if $burning_forbidden}
        <p class="mt-16 panel text-m-semibold">Com perigo muito elevado ou máximo, não é permitido fazer queimas nem queimadas.</p>
        {/if}
        <p class="mt-16 text-m-regular text-neutral-800">{if $burning_forbidden}Nos outros dias, uma{else}Uma{/if} queima de sobrantes agrícolas ou florestais tem de ser registada antes de se fazer, na plataforma do ICNF{if $burn_request} ou através da junta{/if}. Entre 1 de junho e 31 de outubro, ou com o tempo desfavorável, precisa da autorização da câmara municipal.{if !$burn_request} Em caso de dúvida, contacte a junta.{/if}</p>
        <p class="mt-16 flex flex-wrap gap-x-24 gap-y-8 text-m-regular"><a href="https://fogos.icnf.pt/queimasqueimadas">Registar uma queima (ICNF)</a>{if $burn_request}<a href="{$burn_request.url|escape}">{$burn_request.label|escape}</a>{/if}</p>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Sem informação neste momento.</p>
        {/if}
    </section>

    <section aria-labelledby="weather-warnings" class="mt-48 max-w-prose">
        <h2 id="weather-warnings" class="text-xl-bold">Avisos meteorológicos{if $weather.place} <span class="text-m-regular text-neutral-800">· distrito de {$weather.place|escape}</span>{/if}</h2>
        {if $weather.warnings}
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $weather.warnings as $warning}
            <li class="panel">
                <p class="text-m-semibold">Aviso {$warning.label|lower|escape}: {$warning.type|escape}</p>
                <p class="mt-8 text-m-regular"><time datetime="{Content->isoDate value=$warning.starts_at}">{Content->period start=$warning.starts_at end=$warning.ends_at}</time></p>
                {if $warning.text}<p class="mt-8 text-m-regular">{$warning.text|escape}</p>{/if}
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Sem avisos meteorológicos em vigor.</p>
        {/if}
    </section>

    {if $weather.forecast}
    <section aria-labelledby="weather-forecast" class="mt-48 max-w-prose">
        <h2 id="weather-forecast" class="text-xl-bold">Previsão{if $weather.place} <span class="text-m-regular text-neutral-800">· {$weather.place|escape}</span>{/if}</h2>
        <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
            {foreach $weather.forecast as $day}
            <li><span class="font-semibold">{Content->date value=$day.date format='weekday'}</span>: {$day.min}° a {$day.max}°{if $day.description}, {$day.description|lower|escape}{/if}{if $day.rain > 0} · probabilidade de chuva {$day.rain}%{/if}</li>
            {/foreach}
        </ul>
    </section>
    {/if}
    {else}
    <p class="mt-32 max-w-prose text-m-regular text-neutral-800">Não foi possível obter a informação do IPMA neste momento. Tente mais tarde ou consulte <a href="https://www.ipma.pt">www.ipma.pt</a>.</p>
    {/if}
    <p class="mt-48 text-s-regular text-neutral-800">Fonte: IPMA, Instituto Português do Mar e da Atmosfera (dados abertos).</p>
</div>
{/block}
