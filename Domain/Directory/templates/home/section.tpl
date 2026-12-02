{* "Contactos úteis" on the home page: the published entries marked for it
   ($section.items). *}
<section aria-labelledby="home-directory">
    <h2 id="home-directory" class="text-xl-bold text-neutral-900">Contactos úteis</h2>
    <ul class="mt-16 grid gap-16 sm:grid-cols-2 list-none">
        {foreach $section.items as $entry}
        <li class="panel">
            <p class="text-s-semibold text-neutral-800">{$entry->categoryLabel()|escape}</p>
            <p class="mt-8 text-m-bold">{$entry->name|escape}</p>
            {if $entry->phone}<p class="mt-8 text-m-regular"><a href="tel:{$entry->phoneLink()|escape}">{$entry->phone|escape}</a></p>{/if}
            {if $entry->opening_hours}<p class="mt-8 text-s-regular text-neutral-800">{$entry->opening_hours|escape}</p>{/if}
        </li>
        {/foreach}
    </ul>
    <p class="mt-16"><a href="/diretorio" class="text-m-semibold">Ver o diretório</a></p>
</section>
