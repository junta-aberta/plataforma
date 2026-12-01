{* Urgent notices in force, at the top of the home page ($section.items). *}
<section aria-labelledby="home-urgent-notices" class="border-l-8 border-danger-700 bg-danger-50 p-24">
    <h2 id="home-urgent-notices" class="text-xl-bold text-neutral-900">Avisos urgentes</h2>
    <ul class="mt-16 flex flex-col gap-16 list-none">
        {foreach $section.items as $notice}
        <li>
            <h3 class="text-l-bold"><a href="/avisos/{$notice->id}">{$notice->title|escape}</a></h3>
            {if $notice->ends_at}<p class="mt-8 text-s-regular text-neutral-800">Até <time datetime="{Content->isoDate value=$notice->ends_at}">{Content->date value=$notice->ends_at format='datetime'}</time></p>{/if}
        </li>
        {/foreach}
    </ul>
    <p class="mt-16"><a href="/avisos" class="text-m-semibold">Ver todos os avisos</a></p>
</section>
