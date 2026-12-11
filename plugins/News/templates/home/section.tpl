{* The latest news on the home page, beside the «Destaque» (Home/index.tpl
   gives the head): $section.items, without the one in the «Destaque». A
   thumbnail when the news item has an image (never an empty frame), the
   summary and the date. *}
<ul class="home-news-list">
    {foreach $section.items as $item}
    <li class="home-news-item{if $item->cover()} has-image{/if}">
        {Images->img of=$item sizes='132px' class='home-news-image' decorative=true}
        <div class="home-news-text">
            <h3 class="home-item-title"><a href="/noticias/{$item->slug|escape}">{$item->title|escape}</a></h3>
            {if $item->summary}<p class="home-news-summary">{$item->summary|escape}</p>{/if}
            <p class="home-item-meta"><time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
        </div>
    </li>
    {/foreach}
</ul>
