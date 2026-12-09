{* Outages under way or about to start, in the alert band of the home page
   ($section.items). *}
<section aria-labelledby="home-outages" class="urgent-band">
    <h2 id="home-outages" class="sr-only">Cortes previstos</h2>
    <ul class="content urgent-list">
        {foreach $section.items as $outage}
        <li class="urgent-item">
            <span class="urgent-icon">{include file='shared/_icon.tpl' name='warning' size=34}</span>
            <div class="urgent-text">
                <p class="urgent-kicker">{$outage->kindLabel()|escape}{if $outage->operator} · {$outage->operator|escape}{/if}</p>
                <h3 class="urgent-title"><time datetime="{Content->isoDate value=$outage->starts_at}">{Content->period start=$outage->starts_at end=$outage->ends_at}</time></h3>
                <p class="urgent-body">{$outage->area|strip|truncate:240:'…'|escape}</p>
            </div>
            <a href="/cortes" class="urgent-link">Ver os cortes previstos</a>
        </li>
        {/foreach}
    </ul>
</section>
