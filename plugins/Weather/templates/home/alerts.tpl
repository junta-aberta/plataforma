{* IPMA's orange and red weather warnings in force for the district, in the
   alert band at the top of the home page ($section.alerts). *}
<section aria-labelledby="home-weather-alerts" class="urgent-band">
    <h2 id="home-weather-alerts" class="sr-only">Avisos meteorológicos</h2>
    <ul class="content urgent-list">
        {foreach $section.alerts as $alert}
        <li class="urgent-item">
            <span class="urgent-icon">{include file='shared/_icon.tpl' name='warning' size=34}</span>
            <div class="urgent-text">
                <p class="urgent-kicker">Aviso {$alert.label|lower|escape} do IPMA{if $section.place} · distrito de {$section.place|escape}{/if}</p>
                <h3 class="urgent-title">{$alert.type|escape}</h3>
                <p class="urgent-when">{include file='shared/_icon.tpl' name='calendar' size=20}<time datetime="{Content->isoDate value=$alert.starts_at}">{Content->period start=$alert.starts_at end=$alert.ends_at}</time></p>
                {if $alert.text}<p class="urgent-body">{$alert.text|escape}</p>{/if}
            </div>
            <a href="/tempo" class="urgent-link">Ver o tempo e os avisos</a>
        </li>
        {/foreach}
    </ul>
</section>
