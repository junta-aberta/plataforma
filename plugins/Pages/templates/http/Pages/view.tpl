{block name='content'}
<article class="content py-48">
    <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">{$page->title|escape}</h1>
    {$cover = $page->cover()}
    {if $cover}
    <div class="news-hero"{if $cover->width && $cover->width < 800} style="max-width: {$cover->width|string_format:'%d'}px"{/if}>
        {Images->img photo=$cover title=$page->title sizes='(min-width: 864px) 800px, 100vw' class='news-hero-image' eager=true}
    </div>
    {/if}
    <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">
        {Content->paragraphs text=$page->body}
    </div>
    {include file='shared/_gallery.tpl' photos=$page->galleryPhotos() title=$page->title}
    {include file='shared/_section_links.tpl' entries=$section_entries}
</article>
{/block}
