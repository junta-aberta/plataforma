{* Tempo e avisos (/tempo, Weather\Service\WeatherPage): the warnings first
   (one card each, the most serious first), the temperature now beside today,
   the next days (one sky and one icon each; the rain is a field of its own)
   and the rural fire danger, which goes after the next days from November to
   April when it is reduced on both days. The source at the end. *}
{block name='content'}
<div class="content weather-page">
    {include file='shared/_breadcrumb.tpl' current='Tempo e avisos'}
    <div class="weather-head">
        <h1 class="text-2xl-bold text-neutral-900">Tempo e avisos</h1>
        {if $weather}<p class="weather-intro">{$weather.intro|escape}</p>{/if}
        {if $place_label}<p class="text-s-regular text-neutral-800">Dados meteorológicos de {$place_label|escape}.</p>{/if}
    </div>
    {if $weather}

    <section aria-labelledby="weather-warnings" class="weather-section">
        <h2 id="weather-warnings" class="weather-title">Avisos meteorológicos{if $weather.area} <span class="weather-title-note">· {$weather.area|escape}</span>{/if}</h2>
        {if $weather.warnings}
        {foreach $weather.warnings as $warning}
        <article aria-labelledby="{$warning.id}" class="weather-warning is-{$warning.level|escape}">
            <div class="weather-warning-main">
                <div class="weather-warning-head">
                    <span class="ipma-badge is-{$warning.level|escape}">{include file='shared/_icon.tpl' name='warning' size=16}{$warning.label|escape}</span>
                    <h3 id="{$warning.id}" class="weather-warning-title">{$warning.title|escape}</h3>
                </div>
                <p class="text-m-semibold">{$warning.when|escape}</p>
                {if $warning.text}<p>{$warning.text|escape}</p>{/if}
            </div>
            <div class="weather-warning-todo">
                <h4 class="text-m-bold">O que fazer</h4>
                <ul>
                    {foreach $warning.advice as $advice}<li>{$advice|escape}</li>{/foreach}
                    <li>Em perigo imediato, ligue <strong>112</strong>.</li>
                </ul>
                <a href="{$weather.links.civil_protection|escape}" class="more-link">Recomendações da Proteção Civil</a>
            </div>
        </article>
        {/foreach}
        {else}
        <p class="weather-no-warnings">{include file='shared/_icon.tpl' name='check' size=24}<span>Sem avisos meteorológicos{if $weather.area} para o {$weather.area|escape}{/if}.</span></p>
        {/if}
    </section>

    {if $weather.now || $weather.today}
    <div class="weather-now-today">
        {if $weather.now}
        <section aria-labelledby="weather-now" class="panel weather-now">
            <h2 id="weather-now" class="weather-title">Agora</h2>
            <div class="weather-now-main">
                {include file='shared/_icon.tpl' name="sky-`$weather.now.sky`" size=64}
                {if $weather.now.temperature !== null}<p class="weather-now-temperature">{$weather.now.temperature}°</p>{/if}
                <p class="weather-now-sky">{$weather.now.sky_label|escape}{if $weather.now.feels !== null}<br><span class="weather-label">Sensação de {$weather.now.feels}°</span>{/if}</p>
            </div>
            {if $weather.now.temperature !== null}
            <dl class="weather-facts">
                {if $weather.now.wind}<div><dt class="weather-label">Vento</dt><dd>{$weather.now.wind|escape}</dd></div>{/if}
                {if $weather.now.humidity !== null}<div><dt class="weather-label">Humidade</dt><dd>{$weather.now.humidity}%</dd></div>{/if}
                <div><dt class="weather-label">Medido às</dt><dd><time datetime="{$weather.now.observed_iso}">{$weather.now.observed}</time>, estação de {$weather.now.station|escape}</dd></div>
            </dl>
            {else}
            <p class="text-neutral-800">Sem dados recentes da estação meteorológica.</p>
            {/if}
        </section>
        {/if}
        {if $weather.today}
        <section aria-labelledby="weather-today" class="panel weather-today">
            <h2 id="weather-today" class="weather-title">Hoje, {$weather.today.weekday}</h2>
            <dl class="weather-today-list">
                <dt class="weather-label">Mínima e máxima</dt><dd class="weather-today-range">{$weather.today.min}° a {$weather.today.max}°</dd>
                <dt class="weather-label">Chuva</dt><dd>{$weather.today.rain}% de probabilidade</dd>
                {if $weather.today.sunrise}<dt class="weather-label">Nascer do sol</dt><dd>{$weather.today.sunrise}</dd>{/if}
                {if $weather.today.sunset}<dt class="weather-label">Pôr do sol</dt><dd>{$weather.today.sunset}</dd>{/if}
            </dl>
        </section>
        {/if}
    </div>
    {/if}

    {capture name='fire'}
    {if $weather.fire}
    <section aria-labelledby="weather-fire" class="panel weather-section weather-fire">
        <h2 id="weather-fire" class="weather-title">Perigo de incêndio rural</h2>
        {foreach $weather.fire.days as $day}
        <div class="fire-day">
            <p class="fire-day-text"><strong>{$day.label}</strong><span class="fire-day-level">: {$day.name|escape} <span class="weather-label">· nível {$day.level} de 5</span></span></p>
            <ol class="fire-scale" aria-hidden="true">
                {foreach $day.scale as $step}<li class="is-level-{$step.level}{if $step.current} is-current{/if}{if $step.level <= $day.level} is-reached{/if}"><span>{$step.label|escape}</span></li>{/foreach}
            </ol>
        </div>
        {/foreach}
        <p class="weather-fire-text{if $weather.fire.burning_forbidden} is-forbidden{/if}">{$weather.fire.text|escape}</p>
        <p class="flex flex-wrap gap-x-24"><a href="{$weather.links.burning|escape}" class="more-link">Registar uma queima (ICNF)</a>{if $burn_request}<a href="{$burn_request.url|escape}" class="more-link">{$burn_request.label|escape}</a>{/if}</p>
    </section>
    {/if}
    {/capture}
    {if !$weather.fire || !$weather.fire.after_forecast}{$smarty.capture.fire}{/if}

    {if $weather.days}
    <section aria-labelledby="weather-days" class="weather-section">
        <div class="section-head">
            <h2 id="weather-days" class="weather-title">Próximos dias</h2>
            <a href="https://www.ipma.pt" class="section-head-link">Previsão no site do IPMA</a>
        </div>
        <ol class="forecast-days">
            {foreach $weather.days as $day}
            <li class="forecast-day{if $day.today} is-today{/if}">
                <p class="forecast-day-name"><strong>{$day.name}</strong> <span class="weather-label"><time datetime="{$day.date}">{$day.date_label}</time></span></p>
                {include file='shared/_icon.tpl' name="sky-`$day.sky`" size=40}
                <p class="forecast-day-sky">{$day.sky_label|escape}{if $day.wind}<span class="weather-label"> · {$day.wind}</span>{/if}</p>
                <p class="forecast-day-temperature"><span class="sr-only">Máxima </span><strong>{$day.max}°</strong><span class="sr-only">, mínima</span> <span class="weather-label"><span aria-hidden="true">/ </span>{$day.min}°</span></p>
                <p class="forecast-day-rain weather-label{if $day.rain === null} is-dry{/if}">{if $day.rain === null}Sem chuva prevista{else}Chuva: {$day.rain}%{/if}</p>
            </li>
            {/foreach}
        </ol>
    </section>
    {/if}

    {if $weather.fire && $weather.fire.after_forecast}{$smarty.capture.fire}{/if}
    {else}
    <p class="mt-32 max-w-prose text-m-regular text-neutral-800">Não foi possível obter a informação do IPMA neste momento. Tente mais tarde ou consulte <a href="https://www.ipma.pt">www.ipma.pt</a>.</p>
    {/if}
    <p class="weather-source">Fonte: IPMA, Instituto Português do Mar e da Atmosfera (dados abertos).{if $weather && $weather.area} Os avisos são emitidos por distrito; a previsão e a observação são as da estação e do local mais próximos.{/if}</p>
</div>
{/block}
