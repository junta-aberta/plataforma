{* The page of an association with a longer text: the text and, beside it
   (below it before xl), the logo, the contacts and the seat with the map
   and «Direções». *}
{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/associacoes">← Associações e instituições</a></p>
    <p class="mt-16 kicker"><a class="link-standalone" href="/associacoes?tipo={$association->kindSlug()|escape}">{$association->kindLabel()|escape}</a></p>
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$association->name|escape}</h1>
    {if $association->summary}<p class="mt-8 max-w-prose text-l-regular text-neutral-800">{$association->summary|escape}</p>{/if}

    <div class="news-layout mt-24">
        <div class="news-layout-main">
            <div class="flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">{Content->paragraphs text=$association->description}</div>
            <section aria-labelledby="association-share" class="mt-40">
                <h2 id="association-share" class="text-l-bold text-neutral-900">Partilhar</h2>
                <ul class="news-aside-share mt-16">
                    <li><a href="https://www.facebook.com/sharer/sharer.php?u={$share_url|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='facebook'}<span>Facebook</span><span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="https://wa.me/?text={($association->name|cat:' '|cat:$share_url)|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='whatsapp'}<span>WhatsApp</span><span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="mailto:?subject={$association->name|escape:'url'}&amp;body={$share_url|escape:'url'}" class="social-link">{include file='shared/_icon.tpl' name='mail' size=20}<span>Email</span></a></li>
                </ul>
            </section>
        </div>

        <aside class="news-aside" aria-label="Contactos e sede">
            {if $association->cover()}
            <div class="association-card-logo association-page-logo">{Images->img of=$association sizes='240px' class='association-card-logo-image' decorative=true eager=true}</div>
            {/if}
            {if $association->phone || $association->email || $association->website}
            <section class="news-aside-section" aria-labelledby="association-contacts">
                <h2 id="association-contacts" class="news-aside-title">Contactos</h2>
                <ul class="mt-8 association-card-contacts">
                    {if $association->phone}<li>{include file='shared/_icon.tpl' name='phone' size=18}<span><a href="tel:{$association->phoneLink()|escape}">{$association->phone|escape}</a> {Content->phoneNote number=$association->phone}</span></li>{/if}
                    {if $association->email}<li>{include file='shared/_icon.tpl' name='mail' size=18}<a href="mailto:{$association->email|escape}">{$association->email|escape}</a></li>{/if}
                    {if $association->website}<li>{include file='shared/_icon.tpl' name='external' size=18}<a href="{$association->website|escape}" target="_blank" rel="noopener noreferrer">{$association->websiteLabel()|escape}<span class="sr-only"> (abre noutro separador)</span></a></li>{/if}
                </ul>
            </section>
            {/if}
            {if $association->address || $association->hasPoint()}
            <section class="news-aside-section" aria-labelledby="association-seat">
                <h2 id="association-seat" class="news-aside-title">Sede</h2>
                {if $association->address}<p class="mt-8 text-m-regular">{$association->address|escape}</p>{/if}
                {if $street_map|default:null}<div class="mt-16">{include file='shared/_street_map.tpl' readonly=true}</div>{/if}
                {if $association->hasPoint()}
                <p class="mt-16 association-card-directions">
                    <a href="{$association->directionsUrl()|escape}" class="button button-secondary button-small" target="_blank" rel="noopener noreferrer">Direções<span class="sr-only"> no Google Maps (abre noutro separador)</span></a>
                    <a href="{$association->openStreetMapUrl()|escape}" target="_blank" rel="noopener noreferrer">Ver no OpenStreetMap<span class="sr-only"> (abre noutro separador)</span></a>
                </p>
                {/if}
            </section>
            {/if}
        </aside>
    </div>
</article>
{/block}
