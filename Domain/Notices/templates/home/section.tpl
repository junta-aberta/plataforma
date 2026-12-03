{* Urgent notices in force, at the very top of the home page, full width, above
   the main tasks ($section.items): when each one happens in evidence, the
   start of its text and the link to the whole notice. The "Aviso urgente"
   label says it; the red only helps. *}
<section aria-labelledby="home-urgent-notices" class="urgent-band">
    <h2 id="home-urgent-notices" class="sr-only">Avisos urgentes</h2>
    <ul class="content urgent-list">
        {foreach $section.items as $notice}
        <li class="urgent-item">
            <span class="urgent-icon">{include file='shared/_icon.tpl' name='warning' size=34}</span>
            <div class="urgent-text">
                <p class="urgent-kicker">Aviso urgente</p>
                <h3 class="urgent-title">{$notice->title|escape}</h3>
                {if $notice->occurs_from}
                <p class="urgent-when">{include file='shared/_icon.tpl' name='calendar' size=20}<time datetime="{Content->isoDate value=$notice->occurs_from}">{Content->period start=$notice->occurs_from end=$notice->occurs_until}</time></p>
                {/if}
                {if $notice->body}<p class="urgent-body">{$notice->body|regex_replace:'/\R\s*\R.*/su':''|strip|truncate:240:'…'|escape}</p>{/if}
            </div>
            <a href="/avisos/{$notice->id}" class="urgent-link">Ver aviso completo<span class="sr-only">: {$notice->title|escape}</span></a>
        </li>
        {/foreach}
    </ul>
</section>
