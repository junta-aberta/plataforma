{* An event in a list ($event; $heading: 'h2' or 'h3'): the day and month in
   evidence (decorative: the full period, read by screen readers, follows). *}
<article class="event-item">
    <p class="date-badge" aria-hidden="true">
        <span class="date-badge-day">{Content->date value=$event->starts_at format='day'}</span>
        <span class="date-badge-month">{Content->date value=$event->starts_at format='month'}</span>
    </p>
    <div>
        {if $event->kind === 'service'}<p class="kicker">Serviço da junta</p>{/if}
        <{$heading} class="{if $heading === 'h2'}text-xl-bold{else}text-l-bold{/if}"><a href="/agenda/{$event->id}">{$event->title|escape}</a></{$heading}>
        <p class="mt-8 text-m-regular text-neutral-800"><time datetime="{Content->isoDate value=$event->starts_at}">{Content->period start=$event->starts_at end=$event->ends_at}</time></p>
        {if $event->location}<p class="mt-8 text-m-regular text-neutral-800">{$event->location|escape}</p>{/if}
    </div>
</article>
