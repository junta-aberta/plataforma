{* A piece of work in a list ($entry; $heading: 'h2' or 'h3'). The photo is
   optional and decorative here (the title says what was done; its
   description is read on the page of the work); without one the text takes
   the whole row. Only the title is a link. *}
<article class="news-item{if $entry->image_path} news-item-with-image{/if}">
    {Images->img row=$entry sizes='(min-width: 768px) 240px, 100vw' class='news-item-image' decorative=true}
    <div>
        <p class="kicker">{$entry->categoryLabel()|escape}</p>
        <{$heading} class="{if $heading === 'h2'}text-xl-bold{else}text-l-bold{/if}"><a href="/atividade/{$entry->id}">{$entry->title|escape}</a></{$heading}>
        <p class="mt-8 text-s-regular text-neutral-700"><time datetime="{Content->isoDate value=$entry->done_on}">{Content->date value=$entry->done_on}</time>{if $entry->place} · {$entry->place|escape}{/if}</p>
        {if $entry->excerpt()}<p class="mt-8 text-m-regular text-neutral-800">{$entry->excerpt()|truncate:240:'…'|escape}</p>{/if}
    </div>
</article>
