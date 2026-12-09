{* "Em destaque" on the home page (Highlights::forHomePage()): $section.large,
   the highlight marked "destacar em grande" (with its photo only when the
   photo is good for the large use; otherwise a large block of text), and
   $section.grid, the others (all of them when none is marked). Never an
   automatic carousel. A highlight without an image has no empty frame nor a
   generic picture: its text takes the place (label, title and its sentence).
   The link is the title. *}
<section aria-labelledby="home-highlights" class="content home-highlights">
    <h2 id="home-highlights" class="section-title">Em destaque</h2>
    {if $section.featured}
    {* Content of another module marked to be shown large (App\Core\Home\FeaturedContent). *}
    {$featured = $section.featured}
    {if $featured.row && $featured.row->hasLargeImage()}
    <article class="highlight-large">
        {Images->img row=$featured.row sizes='(min-width: 768px) 600px, 100vw' class='highlight-large-image' eager=true}
        <div class="highlight-large-text">
            {if $featured.label}<p class="kicker">{$featured.label|escape}</p>{/if}
            <h3 class="highlight-large-title"><a href="{$featured.url|escape}">{$featured.title|escape}</a></h3>
            {if $featured.subtitle}<p class="highlight-large-subtitle">{$featured.subtitle|escape}</p>{/if}
        </div>
    </article>
    {else}
    <article class="highlight-large-text-only">
        {if $featured.label}<p class="kicker">{$featured.label|escape}</p>{/if}
        <h3 class="highlight-large-title"><a href="{$featured.url|escape}">{$featured.title|escape}</a></h3>
        {if $featured.subtitle}<p class="highlight-large-subtitle">{$featured.subtitle|escape}</p>{/if}
        <a href="{$featured.url|escape}" class="more-link">Ler mais<span class="sr-only">: {$featured.title|escape}</span></a>
    </article>
    {/if}
    {/if}
    {if $section.large}
    {$item = $section.large}
    {if $item->hasLargeImage()}
    <article class="highlight-large">
        {Images->img row=$item sizes='(min-width: 768px) 600px, 100vw' class='highlight-large-image' eager=true}
        <div class="highlight-large-text">
            {if $item->label}<p class="kicker">{$item->label|escape}</p>{/if}
            <h3 class="highlight-large-title"><a href="{$item->link_url|escape}"{if $item->isExternal()} rel="noopener noreferrer"{/if}>{$item->title|escape}</a></h3>
            {if $item->subtitle}<p class="highlight-large-subtitle">{$item->subtitle|escape}</p>{/if}
        </div>
    </article>
    {else}
    <article class="highlight-large-text-only">
        {if $item->label}<p class="kicker">{$item->label|escape}</p>{/if}
        <h3 class="highlight-large-title"><a href="{$item->link_url|escape}"{if $item->isExternal()} rel="noopener noreferrer"{/if}>{$item->title|escape}</a></h3>
        {if $item->subtitle}<p class="highlight-large-subtitle">{$item->subtitle|escape}</p>{/if}
        <a href="{$item->link_url|escape}" class="more-link"{if $item->isExternal()} rel="noopener noreferrer"{/if}>Ler mais<span class="sr-only">: {$item->title|escape}</span></a>
    </article>
    {/if}
    {/if}
    {if $section.grid}
    <ul class="highlight-grid">
        {foreach $section.grid as $item}
        <li class="highlight-item{if $item->image_path} has-image{else} no-image{/if}">
            {Images->img row=$item sizes='(min-width: 768px) 380px, 104px' class='highlight-item-image'}
            <div class="highlight-item-text">
                {if $item->label}<p class="kicker">{$item->label|escape}</p>{/if}
                <h3 class="highlight-item-title"><a href="{$item->link_url|escape}"{if $item->isExternal()} rel="noopener noreferrer"{/if}>{$item->title|escape}</a></h3>
                {if !$item->image_path && $item->subtitle}<p class="highlight-item-subtitle">{$item->subtitle|escape}</p>{/if}
            </div>
        </li>
        {/foreach}
    </ul>
    {/if}
</section>
