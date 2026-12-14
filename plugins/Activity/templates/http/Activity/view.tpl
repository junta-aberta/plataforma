{* A piece of work: category, day and place, the cover, the text, the other
   photos (shared/_gallery.tpl) and the links to share it (plain links, no
   scripts of the networks). *}
{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/atividade">← Atividade da junta</a></p>
    <p class="mt-16 kicker"><a class="link-standalone" href="/atividade?categoria={$entry->categorySlug()|escape}">{$entry->categoryLabel()|escape}</a></p>
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$entry->title|escape}</h1>
    <p class="mt-8 text-m-regular text-neutral-800"><time datetime="{Content->isoDate value=$entry->done_on}">{Content->date value=$entry->done_on}</time>{if $entry->place} · {$entry->place|escape}{/if}</p>
    {$cover = $entry->cover()}
    {if $cover}
    <div class="news-hero"{if $cover->width && $cover->width < 800} style="max-width: {$cover->width|string_format:'%d'}px"{/if}>
        {Images->img photo=$cover title=$entry->title sizes='(min-width: 864px) 800px, 100vw' class='news-hero-image' eager=true}
    </div>
    {/if}
    {if $entry->body}
    <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">{Content->paragraphs text=$entry->body}</div>
    {/if}
    {include file='shared/_gallery.tpl' photos=$entry->galleryPhotos() title=$entry->title}
    <section aria-labelledby="activity-share" class="mt-40">
        <h2 id="activity-share" class="text-l-bold text-neutral-900">Partilhar</h2>
        <ul class="news-aside-share mt-16">
            <li><a href="https://www.facebook.com/sharer/sharer.php?u={$share_url|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='facebook'}<span>Facebook</span><span class="sr-only"> (abre noutro separador)</span></a></li>
            <li><a href="https://wa.me/?text={($entry->title|cat:' '|cat:$share_url)|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='whatsapp'}<span>WhatsApp</span><span class="sr-only"> (abre noutro separador)</span></a></li>
            <li><a href="mailto:?subject={$entry->title|escape:'url'}&amp;body={$share_url|escape:'url'}" class="social-link">{include file='shared/_icon.tpl' name='mail' size=20}<span>Email</span></a></li>
        </ul>
    </section>
</article>
{/block}
