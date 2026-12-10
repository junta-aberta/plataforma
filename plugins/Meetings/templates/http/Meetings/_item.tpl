{* A meeting in the list ($meeting, $documents of the page): the date in
   evidence, the name (link to its page), the status, when and where, and its
   documents. *}
{$status = $meeting->status()}
<article class="event-item">
    <time class="date-badge" datetime="{Content->isoDate value=$meeting->starts_at}" aria-hidden="true">
        <span class="date-badge-day">{Content->date value=$meeting->starts_at format='day'}</span>
        <span class="date-badge-month">{Content->date value=$meeting->starts_at format='month'}</span>
    </time>
    <div class="min-w-0">
        <p><span class="meeting-status meeting-status-{$status.state}">{$status.label|escape}</span>{if !$meeting->public} <span class="meeting-status">Não aberta ao público</span>{/if}</p>
        <h3 class="mt-8 text-l-bold"><a href="/reunioes/{$meeting->id}">{$meeting->title()|escape}</a></h3>
        <p class="mt-8 text-m-regular text-neutral-800">
            <time datetime="{Content->isoDate value=$meeting->starts_at}">{Content->date value=$meeting->starts_at format='weekdayYear'}, às {Content->date value=$meeting->starts_at format='time'}</time>
            {if $meeting->place} · {$meeting->place|escape}{/if}
        </p>
        {if $meeting->cancelled && $meeting->cancel_reason}<p class="mt-8 text-m-regular text-neutral-900">{$meeting->cancel_reason|escape}</p>{/if}
        {if !empty($documents[$meeting->id])}
        <div class="mt-8">{include file="file:`$smarty.current_dir`/_documents.tpl" meeting_documents=$documents[$meeting->id]}</div>
        {/if}
    </div>
</article>
