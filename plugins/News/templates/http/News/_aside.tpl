{*
 * Side column of the news pages (beside the text from xl, below it before):
 * the other latest news (on a news item: $other_news), the next days in the
 * freguesia ($aside_upcoming, App\Core\Home\UpcomingDays), sharing the news
 * item ($share_url, only a published one; plain links, no scripts or widgets
 * of the networks) and how to follow the news (the feed and the freguesia's
 * pages on social networks). A section without content is left out.
 *}
<aside class="news-aside" aria-label="Mais da freguesia">
    {if isset($other_news) && $other_news}
    <section aria-labelledby="aside-news" class="news-aside-section">
        <h2 id="aside-news" class="news-aside-title">Outras notícias</h2>
        <ul class="news-aside-list">
            {foreach $other_news as $other}
            <li class="news-aside-news{if $other->cover()} has-image{/if}">
                {Images->img of=$other sizes='96px' class='news-aside-image' decorative=true}
                <div>
                    <a href="/noticias/{$other->slug|escape}">{$other->title|escape}</a>
                    <p class="news-aside-meta"><time datetime="{Content->isoDate value=$other->published_at}">{Content->date value=$other->published_at}</time></p>
                </div>
            </li>
            {/foreach}
        </ul>
        <p class="news-aside-more"><a class="link-standalone" href="/noticias">Ver todas as notícias</a></p>
    </section>
    {/if}

    {if $aside_upcoming}
    <section aria-labelledby="aside-upcoming" class="news-aside-section">
        <h2 id="aside-upcoming" class="news-aside-title">Próximos dias na freguesia</h2>
        <ol class="news-aside-list">
            {foreach $aside_upcoming as $day}
            <li class="news-aside-day">
                <time datetime="{Content->isoDate value=$day.starts_at}" class="news-aside-date">
                    <span class="news-aside-date-day">{Content->date value=$day.starts_at format='day'}</span>
                    <span class="news-aside-date-month">{Content->date value=$day.starts_at format='month'}</span>
                </time>
                <div>
                    <a href="{$day.url|escape}">{$day.title|escape}</a>
                    <p class="news-aside-meta">{$day.kind_label|escape} · {Content->dayTimes start=$day.starts_at end=$day.ends_at}{if $day.place} · {$day.place|escape}{/if}</p>
                </div>
            </li>
            {/foreach}
        </ol>
        {if $features.events}<p class="news-aside-more"><a class="link-standalone" href="/agenda">Ver a agenda completa</a></p>{/if}
    </section>
    {/if}

    {if isset($share_url) && $share_url}
    <section aria-labelledby="aside-share" class="news-aside-section">
        <h2 id="aside-share" class="news-aside-title">Partilhar esta notícia</h2>
        <ul class="news-aside-share">
            <li><a href="https://www.facebook.com/sharer/sharer.php?u={$share_url|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='facebook'}<span>Facebook</span><span class="sr-only"> (abre noutro separador)</span></a></li>
            <li><a href="https://wa.me/?text={($item->title|cat:' '|cat:$share_url)|escape:'url'}" class="social-link" target="_blank" rel="noopener noreferrer">{include file='shared/_social_icon.tpl' name='whatsapp'}<span>WhatsApp</span><span class="sr-only"> (abre noutro separador)</span></a></li>
            <li><a href="mailto:?subject={$item->title|escape:'url'}&amp;body={$share_url|escape:'url'}" class="social-link">{include file='shared/_icon.tpl' name='mail' size=20}<span>Email</span></a></li>
        </ul>
    </section>
    {/if}

    <section aria-labelledby="aside-follow" class="news-aside-section">
        <h2 id="aside-follow" class="news-aside-title">Acompanhar as notícias</h2>
        {if $social_links}
        <p class="news-aside-text">A junta também publica nas redes sociais:</p>
        {include file='shared/_social_links.tpl' links=$social_links}
        {/if}
        <p class="news-aside-text"><a href="/noticias.rss">Feed RSS das notícias</a>, para um leitor de feeds.</p>
    </section>
</aside>
