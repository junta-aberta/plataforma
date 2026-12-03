{* "Últimas notícias" on the home page: the 4 latest published news
   ($section.items); a thumbnail when the news item has an image, the summary
   when it has none (the row never keeps an empty frame). *}
<section aria-labelledby="home-news" class="home-news">
    <h2 id="home-news" class="section-title">Últimas notícias</h2>
    {if $section.items}
    <ul class="news-rows">
        {foreach $section.items as $item}
        <li class="news-row{if $item->image_path} has-image{/if}">
            {Images->img row=$item sizes='(min-width: 768px) 160px, 88px' class='news-row-image'}
            <div class="news-row-text">
                <h3 class="news-row-title"><a href="/noticias/{$item->slug|escape}">{$item->title|escape}</a></h3>
                <p class="news-row-date"><time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
                {if !$item->image_path && $item->summary}<p class="news-row-summary">{$item->summary|escape}</p>{/if}
            </div>
        </li>
        {/foreach}
    </ul>
    <p><a href="/noticias" class="more-link">Todas as notícias{include file='shared/_icon.tpl' name='arrow' size=18}</a></p>
    {else}
    <p class="text-m-regular text-neutral-800">Ainda não há notícias publicadas.</p>
    {/if}
</section>
