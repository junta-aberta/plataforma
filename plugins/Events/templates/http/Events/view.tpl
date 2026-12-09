{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a href="/agenda">← Agenda</a></p>
    <h1 class="mt-16 text-2xl-bold md:text-3xl-bold text-neutral-900">{$event->title|escape}</h1>
    <dl class="mt-24 grid max-w-prose grid-cols-[auto_1fr] gap-x-16 gap-y-8 text-m-regular">
        <dt class="font-semibold">Quando</dt>
        <dd><time datetime="{Content->isoDate value=$event->starts_at}">{Content->period start=$event->starts_at end=$event->ends_at}</time></dd>
        {if $event->location}
        <dt class="font-semibold">Onde</dt>
        <dd>{$event->location|escape}</dd>
        {/if}
    </dl>
    <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">
        {Content->paragraphs text=$event->description}
    </div>
</article>
{/block}
