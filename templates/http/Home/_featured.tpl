{* The «Destaque» of the home page ($entry, from FeaturedContent::current()):
   the first published highlight, else the featured news item, else the latest
   one. The photo only when it is large enough (ResponsiveImages, 16:9);
   without it the text is larger, never an empty frame. $entry.more links to
   the other highlights («Mais destaques (N)»). *}
{$large = $entry.row && $entry.row->hasLargeImage()}
<article aria-labelledby="home-featured" class="home-featured{if $large} has-image{/if}">
    {if $large}{Images->img of=$entry.row sizes='(min-width: 1280px) 560px, (min-width: 768px) 50vw, 100vw' class='home-featured-image' decorative=true}{/if}
    <div class="home-featured-text">
        <p class="home-kicker">{if $entry.label}{$entry.label|escape} · {/if}Em destaque</p>
        <h3 id="home-featured" class="home-featured-title"><a href="{$entry.url|escape}"{if $entry.external} rel="noopener noreferrer"{/if}>{$entry.title|escape}</a></h3>
        {if $entry.subtitle}<p class="home-featured-subtitle">{$entry.subtitle|escape}</p>{/if}
        {if $entry.date}<p class="home-item-meta"><time datetime="{Content->isoDate value=$entry.date}">{Content->date value=$entry.date}</time></p>{/if}
        {if $entry.more}<p class="home-featured-more"><a class="link-standalone" href="{$entry.more.url|escape}">{$entry.more.label|escape} <span aria-hidden="true">→</span></a></p>{/if}
    </div>
</article>
