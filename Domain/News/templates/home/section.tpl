{* News section of the home page: the 3 latest published news ($section.items). *}
<section aria-labelledby="home-news">
    <h2 id="home-news" class="text-xl-bold text-neutral-900">Notícias</h2>
    {if $section.items}
    <ul class="mt-16 flex flex-col gap-24 list-none">
        {foreach $section.items as $item}
        <li>
            <article>
                <h3 class="text-l-bold"><a href="/noticias/{$item->slug|escape}">{$item->title|escape}</a></h3>
                <p class="mt-8 text-s-regular text-neutral-700"><time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
                {if $item->summary}<p class="mt-8 text-m-regular text-neutral-800">{$item->summary|escape}</p>{/if}
            </article>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-8 text-m-regular text-neutral-800">Ainda não há notícias publicadas.</p>
    {/if}
    <p class="mt-16"><a href="/noticias" class="text-m-semibold">Ver todas as notícias</a></p>
</section>
