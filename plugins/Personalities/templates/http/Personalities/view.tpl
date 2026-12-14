{* The page of a personality: the photo with its origin, the biography and
   the links to share it; beside it (below it before xl), the other people of
   the same area. *}
{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/personalidades">← Personalidades</a></p>
    <p class="mt-16 kicker"><a class="link-standalone" href="/personalidades?tipo={$person->kindSlug()|escape}">{$person->kindLabel()|escape}</a></p>
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$person->name|escape}</h1>
    {if $person->years()}<p class="mt-8 text-l-regular text-neutral-800"><span aria-hidden="true">{$person->years()|escape}</span><span class="sr-only">{$person->yearsSpoken()|escape}</span></p>{/if}
    {if $person->summary}<p class="mt-8 max-w-prose text-l-regular text-neutral-800">{$person->summary|escape}</p>{/if}

    <div class="news-layout mt-24">
        <div class="news-layout-main">
            {$photo = $person->cover()}
            {if $photo}
            <figure class="personality-photo">
                {Images->img photo=$photo title=$person->name sizes='(min-width: 768px) 360px, 100vw' class='personality-photo-image' eager=true}
                {if $person->photo_credit}<figcaption class="mt-8 text-s-regular text-neutral-700">{$person->photo_credit|escape}</figcaption>{/if}
            </figure>
            {/if}
            <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">{Content->paragraphs text=$person->biography}</div>
            <section aria-labelledby="person-share" class="mt-40">
                <h2 id="person-share" class="text-l-bold text-neutral-900">Partilhar</h2>
                <ul class="news-aside-share mt-16">
                    <li><a href="https://www.facebook.com/sharer/sharer.php?u={$share_url|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='facebook'}<span>Facebook</span><span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="https://wa.me/?text={($person->name|cat:' '|cat:$share_url)|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='whatsapp'}<span>WhatsApp</span><span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="mailto:?subject={$person->name|escape:'url'}&amp;body={$share_url|escape:'url'}" class="social-link">{include file='shared/_icon.tpl' name='mail' size=20}<span>Email</span></a></li>
                </ul>
            </section>
        </div>

        {if $others}
        <aside class="news-aside" aria-label="Outras personalidades">
            <section class="news-aside-section" aria-labelledby="person-others">
                <h2 id="person-others" class="news-aside-title">Outras personalidades: {$person->kindLabel()|lower|escape}</h2>
                <ul class="news-aside-list">
                    {foreach $others as $other}
                    <li><a href="{$other->url()|escape}">{$other->name|escape}</a>{if $other->years()} <span class="text-neutral-700">({$other->years()|escape})</span>{/if}</li>
                    {/foreach}
                </ul>
            </section>
        </aside>
        {/if}
    </div>
    <script type="application/ld+json">{$json_ld nofilter}</script>
</article>
{/block}
