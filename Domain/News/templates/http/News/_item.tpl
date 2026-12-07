{* A news item in a list ($item; $heading: 'h2' or 'h3'; $category_names,
   optional: id => name of the categories). The image is optional and
   decorative here (the title says what the news is about; its description is
   read on the news item's page); without one the text takes the whole row.
   Only the title is a link. *}
<article class="news-item{if $item->image_path} news-item-with-image{/if}">
    {Images->img row=$item sizes='(min-width: 768px) 240px, 100vw' class='news-item-image'}
    <div>
        {if isset($category_names) && $item->category_id && isset($category_names[$item->category_id])}<p class="kicker">{$category_names[$item->category_id]|escape}</p>{/if}
        <{$heading} class="{if $heading === 'h2'}text-xl-bold{else}text-l-bold{/if}"><a href="/noticias/{$item->slug|escape}">{$item->title|escape}</a></{$heading}>
        <p class="mt-8 text-s-regular text-neutral-700"><time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
        {if $item->summary}<p class="mt-8 text-m-regular text-neutral-800">{$item->summary|escape}</p>{/if}
    </div>
</article>
