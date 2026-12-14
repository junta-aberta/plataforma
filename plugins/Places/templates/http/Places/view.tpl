{* A place of interest: the text, the cover and the other photos (the
   gallery with the lightbox, shared/_gallery.tpl) and the links to share it;
   beside it (below it before xl), how to get there (the map of the
   freguesia, the directions), how to visit it, the access, what there is on
   the spot, the contacts and the other places of the same category. *}
{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/locais">← Locais de interesse</a></p>
    <p class="mt-16 kicker"><a class="link-standalone" href="/locais?categoria={$place->categorySlug()|escape}">{$place->categoryLabel()|escape}</a></p>
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$place->name|escape}</h1>
    {if $place->summary}<p class="mt-8 max-w-prose text-l-regular text-neutral-800">{$place->summary|escape}</p>{/if}

    <div class="news-layout mt-24">
        <div class="news-layout-main">
            {$cover = $place->cover()}
            {if $cover}
            <div class="news-hero"{if $cover->width && $cover->width < 800} style="max-width: {$cover->width|string_format:'%d'}px"{/if}>
                {Images->img photo=$cover title=$place->name sizes='(min-width: 864px) 800px, 100vw' class='news-hero-image' eager=true}
            </div>
            {/if}
            {if $place->description}
            <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">{Content->paragraphs text=$place->description}</div>
            {/if}
            {include file='shared/_gallery.tpl' photos=$place->galleryPhotos() title=$place->name}
            <section aria-labelledby="place-share" class="mt-40">
                <h2 id="place-share" class="text-l-bold text-neutral-900">Partilhar</h2>
                <ul class="news-aside-share mt-16">
                    <li><a href="https://www.facebook.com/sharer/sharer.php?u={$share_url|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='facebook'}<span>Facebook</span><span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="https://wa.me/?text={($place->name|cat:' '|cat:$share_url)|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='whatsapp'}<span>WhatsApp</span><span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="mailto:?subject={$place->name|escape:'url'}&amp;body={$share_url|escape:'url'}" class="social-link">{include file='shared/_icon.tpl' name='mail' size=20}<span>Email</span></a></li>
                </ul>
            </section>
        </div>

        <aside class="news-aside" aria-label="Informação para a visita">
            {if $place->address || $place->hasPoint()}
            <section class="news-aside-section" aria-labelledby="place-where">
                <h2 id="place-where" class="news-aside-title">Como chegar</h2>
                {if $place->address}<p class="mt-8 text-m-regular">{$place->address|escape}</p>{/if}
                {if $street_map|default:null}<div class="mt-16">{include file='shared/_street_map.tpl' readonly=true}</div>{/if}
                {if $place->hasPoint()}
                <ul class="mt-16 place-links">
                    <li><a href="{$place->directionsUrl()|escape}" target="_blank" rel="noopener noreferrer">Direções no Google Maps<span class="sr-only"> (abre noutro separador)</span></a></li>
                    <li><a href="{$place->openStreetMapUrl()|escape}" target="_blank" rel="noopener noreferrer">Ver no OpenStreetMap<span class="sr-only"> (abre noutro separador)</span></a></li>
                </ul>
                <p class="mt-8 text-s-regular text-neutral-700">Coordenadas: {$place->latLng()|replace:",":", "|escape}</p>
                {/if}
            </section>
            {/if}
            {if $place->visiting}
            <section class="news-aside-section" aria-labelledby="place-visiting">
                <h2 id="place-visiting" class="news-aside-title">{if $place->category === 'festivities'}Quando{else}Visitas e horário{/if}</h2>
                <div class="mt-8 flex flex-col gap-8 text-m-regular">{Content->paragraphs text=$place->visiting}</div>
            </section>
            {/if}
            {if $place->accessibility}
            <section class="news-aside-section" aria-labelledby="place-accessibility">
                <h2 id="place-accessibility" class="news-aside-title">Acessibilidade</h2>
                <div class="mt-8 flex flex-col gap-8 text-m-regular">{Content->paragraphs text=$place->accessibility}</div>
            </section>
            {/if}
            {$facilities = $place->facilityLabels()}
            {if $facilities}
            <section class="news-aside-section" aria-labelledby="place-facilities">
                <h2 id="place-facilities" class="news-aside-title">No local</h2>
                <ul class="mt-8 place-facilities">
                    {foreach $facilities as $label}<li>{include file='shared/_icon.tpl' name='check' size=18}<span>{$label|escape}</span></li>{/foreach}
                </ul>
            </section>
            {/if}
            {if $place->phone || $place->email || $place->website}
            <section class="news-aside-section" aria-labelledby="place-contacts">
                <h2 id="place-contacts" class="news-aside-title">Contactos</h2>
                <ul class="mt-8 place-links">
                    {if $place->phone}<li><a href="tel:{$place->phoneLink()|escape}">{$place->phone|escape}</a> {Content->phoneNote number=$place->phone}</li>{/if}
                    {if $place->email}<li><a href="mailto:{$place->email|escape}">{$place->email|escape}</a></li>{/if}
                    {if $place->website}<li><a href="{$place->website|escape}" target="_blank" rel="noopener noreferrer">{$place->website|regex_replace:'#^https?://(www\.)?#':''|regex_replace:'#/$#':''|escape}<span class="sr-only"> (abre noutro separador)</span></a></li>{/if}
                </ul>
            </section>
            {/if}
            {if $others}
            <section class="news-aside-section" aria-labelledby="place-others">
                <h2 id="place-others" class="news-aside-title">Outros locais: {$place->categoryLabel()|lower|escape}</h2>
                <ul class="news-aside-list">
                    {foreach $others as $other}
                    <li><a href="{$other->url()|escape}">{$other->name|escape}</a></li>
                    {/foreach}
                </ul>
            </section>
            {/if}
        </aside>
    </div>
    <script type="application/ld+json">{$json_ld nofilter}</script>
</article>
{/block}
