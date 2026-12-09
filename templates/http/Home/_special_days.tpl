{* The junta's special days of the next week, at the top of the home page
   ($notices, OpeningHours::upcomingSpecialDays()): closures, other hours, a
   holiday on which it opens. Shown from a week before until the day ends; the
   days with the same reason and hours together. Written out (dates and hours
   in words, an icon beside a title), never only a colour; a normal section,
   not role=alert. *}
<section aria-labelledby="home-special-days" class="urgent-band is-hours">
    <h2 id="home-special-days" class="sr-only">Alteração de horário na junta</h2>
    <ul class="content urgent-list">
        {foreach $notices as $notice}
        <li class="urgent-item">
            <span class="urgent-icon">{include file='shared/_icon.tpl' name='clock' size=34}</span>
            <div class="urgent-text">
                <p class="urgent-kicker">Alteração de horário</p>
                <h3 class="urgent-title">{if count($notice.dates) == 1}<time datetime="{$notice.dates[0]}">{$notice.when|escape}</time>{else}{$notice.when|escape}{/if}</h3>
                <p class="urgent-body">{$notice.label|escape}. {if $notice.closed}A junta está encerrada.{else}Horário: {Content->hours text=$notice.hours}.{/if}</p>
            </div>
            <a href="#horario" class="urgent-link">Ver o horário</a>
        </li>
        {/foreach}
    </ul>
</section>
