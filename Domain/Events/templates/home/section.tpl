{* Agenda section of the home page: the next 3 events ($section.items). *}
<section aria-labelledby="home-events">
    <h2 id="home-events" class="text-xl-bold text-neutral-900">Agenda</h2>
    {if $section.items}
    <ul class="mt-16 flex flex-col gap-24 list-none">
        {foreach $section.items as $event}
        <li>
            <article>
                <h3 class="text-l-bold"><a href="/agenda/{$event->id}">{$event->title|escape}</a></h3>
                <p class="mt-8 text-s-regular text-neutral-800"><time datetime="{Content->isoDate value=$event->starts_at}">{Content->period start=$event->starts_at end=$event->ends_at}</time>{if $event->location} · {$event->location|escape}{/if}</p>
            </article>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-8 text-m-regular text-neutral-800">Não há eventos agendados.</p>
    {/if}
    <p class="mt-16"><a href="/agenda" class="text-m-semibold">Ver a agenda</a></p>
</section>
