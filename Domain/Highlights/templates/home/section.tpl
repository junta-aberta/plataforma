{* Highlights of the home page ($section.items): a grid of cards, never an
   automatic carousel (it would move under the reader and hide content). The
   whole card is the link; the image is decorative (the title says it). *}
<section aria-labelledby="home-highlights">
    <h2 id="home-highlights" class="sr-only">Destaques</h2>
    <ul class="grid gap-24 sm:grid-cols-2 lg:grid-cols-3 list-none">
        {foreach $section.items as $item}
        <li class="highlight-card">
            <a href="{$item->link_url|escape}" class="no-underline"{if $item->isExternal()} rel="noopener noreferrer"{/if}>
                <img src="/{$item->image_path|escape}" alt="" class="w-full aspect-video object-cover rounded" loading="lazy">
                <span class="mt-8 block text-l-bold">{$item->title|escape}</span>
                {if $item->subtitle}<span class="mt-8 block text-m-regular text-neutral-800">{$item->subtitle|escape}</span>{/if}
            </a>
        </li>
        {/foreach}
    </ul>
</section>
