{* Home page: the next public meeting or session ($section.meeting,
   $section.status; $section.agenda, the first items of its agenda, and
   $section.more, how many others), with when and where. *}
{$meeting = $section.meeting}
<section aria-labelledby="home-meetings" class="home-news">
    <h2 id="home-meetings" class="section-title">Próxima reunião pública</h2>
    <article class="panel event-item">
        <time class="date-badge" datetime="{Content->isoDate value=$meeting->starts_at}" aria-hidden="true">
            <span class="date-badge-day">{Content->date value=$meeting->starts_at format='day'}</span>
            <span class="date-badge-month">{Content->date value=$meeting->starts_at format='month'}</span>
        </time>
        <div class="min-w-0">
            <p><span class="meeting-status meeting-status-{$section.status.state}">{$section.status.label|escape}</span></p>
            <h3 class="mt-8 text-l-bold"><a href="/reunioes/{$meeting->id}">{$meeting->title()|escape}</a></h3>
            <p class="mt-8 text-m-regular text-neutral-800"><time datetime="{Content->isoDate value=$meeting->starts_at}">{Content->date value=$meeting->starts_at format='weekdayYear'}, às {Content->date value=$meeting->starts_at format='time'}</time>{if $meeting->place} · {$meeting->place|escape}{/if}</p>
            {if $section.agenda}
            <p class="mt-8 text-m-regular text-neutral-900">Na ordem do dia: {foreach $section.agenda as $item}{$item|escape}{if !$item@last}; {/if}{/foreach}{if $section.more}; e {if $section.more === 1}mais um ponto{else}mais {$section.more} pontos{/if}{/if}.</p>
            {/if}
            <p class="mt-8 text-s-regular text-neutral-700">Aberta ao público: pode assistir.</p>
        </div>
    </article>
    <p><a href="/reunioes" class="more-link">Todas as reuniões e sessões{include file='shared/_icon.tpl' name='arrow' size=18}</a></p>
</section>
