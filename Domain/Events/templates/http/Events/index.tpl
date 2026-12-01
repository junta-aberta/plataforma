{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Agenda</h1>
    {if $events}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $events as $event}
        <li class="flex gap-24">
            <p class="flex w-64 shrink-0 flex-col items-center rounded-8 border-2 border-primary-ui py-8 text-primary-text" aria-hidden="true">
                <span class="text-xl-bold">{Content->date value=$event->starts_at format='day'}</span>
                <span class="text-s-semibold uppercase">{Content->date value=$event->starts_at format='month'}</span>
            </p>
            <article>
                <h2 class="text-xl-bold"><a href="/agenda/{$event->id}">{$event->title|escape}</a></h2>
                <p class="mt-8 text-m-regular text-neutral-800"><time datetime="{Content->isoDate value=$event->starts_at}">{Content->period start=$event->starts_at end=$event->ends_at}</time></p>
                {if $event->location}<p class="mt-8 text-m-regular text-neutral-800">{$event->location|escape}</p>{/if}
            </article>
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">Não há eventos agendados.</p>
    {/if}
</div>
{/block}
