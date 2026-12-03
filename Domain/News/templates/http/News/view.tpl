{* A news item. Its image, when it has one, with its description (or alt=""
   when decorative), never larger than the image itself: a small image is shown
   in its own size, not stretched. *}
{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a href="/noticias">← Notícias</a></p>
    <h1 class="mt-16 text-2xl-bold md:text-3xl-bold text-neutral-900">{$item->title|escape}</h1>
    <p class="mt-8 text-s-regular text-neutral-700">Publicada a <time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
    {if $item->summary}<p class="mt-24 max-w-prose text-l-regular text-neutral-900">{$item->summary|escape}</p>{/if}
    {if $item->image_path}
    <div class="news-hero"{if $item->image_width && $item->image_width < 800} style="max-width: {$item->image_width|string_format:'%d'}px"{/if}>
        {Images->img row=$item sizes='(min-width: 864px) 800px, 100vw' class='news-hero-image' eager=true}
    </div>
    {/if}
    <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">
        {Content->paragraphs text=$item->body}
    </div>
</article>
{/block}
