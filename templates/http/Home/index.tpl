{* Public home page of the tenant: what the resident comes to do, in a fixed
   order, the same in every freguesia and every style (the junta only turns
   modules on and off; a style changes only the header and the menu):

   1. the notices of the next days ($notice_strip, Home/_notice_strip.tpl);
   2. the photo of the freguesia (tenants.cover_*; its description is only the
      alternative text, the caption the junta writes, cover_caption, goes in
      the top corner, where the search never covers it) or, without one, an
      illustration. On screens wider than the content, the photo keeps the
      width of the content (never wider than the photo itself) and the sides
      show the same image, blurred: a second <img> with the same srcset and
      sizes, so the browser downloads the photo once; over its bottom, the title and
      the search, then the main tasks ($home_tasks, HomeTasks). With notices the
      photo is lower and, on the phone, goes after the tasks;
   3. «O que vem aí»: the next days ($upcoming_days, UpcomingDays) beside the
      next public meeting (slot meeting);
   4. the «Destaque» ($featured, FeaturedContent, Home/_featured.tpl) beside
      the latest news (slot news);
   5. the junta's activity beside the documents (slots activity, documents);
   6. the latest album (slot gallery);
   7. «Encontre também» ($home_links, Home/_links.tpl).

   The name, coat of arms, opening hours and contacts are in the header and
   footer of the layout, never repeated here. *}
{block name='content'}
{if $notice_strip}{include file='Home/_notice_strip.tpl' strip=$notice_strip}{/if}

<section aria-labelledby="home-tasks" class="home-hero{if $notice_strip} has-notices{/if}">
    <div class="home-hero-media">
        {if $tenant->cover_path}
        {$hero_sizes = '(min-width: 1280px) 1216px, 100vw'}
        <div class="home-hero-fill" aria-hidden="true">{Images->img row=$tenant prefix='cover' sizes=$hero_sizes class='home-hero-fill-image' eager=true decorative=true}</div>
        <div class="home-hero-frame"{if $tenant->cover_width} style="--photo-width: {(int)$tenant->cover_width}px"{/if}>
            {Images->img row=$tenant prefix='cover' sizes=$hero_sizes class='home-hero-image' eager=true}
            {if $tenant->cover_caption}<p class="home-hero-caption">{$tenant->cover_caption|escape}</p>{/if}
        </div>
        {else}
        {include file='Home/_illustration.tpl'}
        {/if}
    </div>
    <div class="content home-hero-inner">
        <div class="home-hero-panel">
            <h1 id="home-tasks" class="home-title">{if $home_tasks}O que precisa de tratar?{else}{$tenant->name|escape}{/if}</h1>
            {if $search_enabled}
            <form method="get" action="/pesquisa" role="search" class="site-search home-search">
                <label for="home-search" class="site-search-label">Pesquisar no site</label>
                <span class="site-search-row">
                    <input type="search" id="home-search" name="q" maxlength="200" class="site-search-input" placeholder="Ex.: atestado de residência">
                    <button type="submit" class="site-search-button">{include file='shared/_icon.tpl' name='search' size=22}<span class="home-search-text">Pesquisar</span></button>
                </span>
            </form>
            {/if}
        </div>
        {if $home_tasks}
        <ul class="task-grid has-{$home_tasks|count}">
            {foreach $home_tasks as $task}
            <li>
                <a href="{$task.url|escape}" class="link-card">
                    <span class="link-card-icon" aria-hidden="true">{include file='shared/_icon.tpl' name=$task.icon size=22}</span>
                    <span class="link-card-text">
                        <span class="link-card-title">{$task.label|escape}</span>
                        <span class="link-card-description">{$task.description|escape}</span>
                    </span>
                </a>
            </li>
            {/foreach}
        </ul>
        {/if}
        {if $home_tasks_overview}
        <p class="task-grid-overview"><a href="{$home_tasks_overview.url|escape}" class="more-link">{$home_tasks_overview.label|escape} <span aria-hidden="true">→</span></a></p>
        {/if}
    </div>
</section>

{$meeting = $home_sections.meeting|default:null}
{if $upcoming_days || $meeting}
<section aria-labelledby="home-upcoming" class="home-upcoming">
    <div class="content home-band-inner">
        {if $features.events|default:false}{$agenda_url = '/agenda'}{else}{$agenda_url = ''}{/if}
        {include file='shared/_section_head.tpl' id='home-upcoming' title='O que vem aí' url=$agenda_url link='Agenda completa'}
        <div class="home-upcoming-grid{if $upcoming_days && $meeting} has-meeting{/if}">
            {if $upcoming_days}
            <ol class="upcoming-list">
                {foreach $upcoming_days as $item}
                <li class="upcoming-item upcoming-{$item.kind}">
                    <time datetime="{Content->isoDate value=$item.starts_at}" class="upcoming-date">
                        <span class="upcoming-day">{Content->date value=$item.starts_at format='day'}</span>
                        <span class="upcoming-month">{Content->date value=$item.starts_at format='month'}</span>
                    </time>
                    <div class="upcoming-text">
                        <p class="upcoming-kind">{$item.kind_label|escape}</p>
                        <a href="{$item.url|escape}" class="home-item-title upcoming-title">{$item.title|escape}</a>
                        <p class="home-item-meta">{Content->dayTimes start=$item.starts_at end=$item.ends_at}{if $item.place} · {$item.place|escape}{/if}</p>
                    </div>
                </li>
                {/foreach}
                {if count($upcoming_days) === 1}
                <li class="upcoming-empty">Por agora, não há mais nada marcado.</li>
                {/if}
            </ol>
            {/if}
            {if $meeting}{include file="file:`$meeting.template`" section=$meeting.vars}{/if}
        </div>
    </div>
</section>
{/if}

{$news = $home_sections.news|default:null}
{if $featured || $news}
<section aria-labelledby="home-news" class="content home-block home-news">
    {if $features.news|default:false}
    {include file='shared/_section_head.tpl' id='home-news' title='Notícias' url='/noticias' link='Todas as notícias'}
    {else}
    {include file='shared/_section_head.tpl' id='home-news' title='Em destaque'}
    {/if}
    <div class="home-news-grid{if $featured && $news} has-both{/if}">
        {if $featured}{include file='Home/_featured.tpl' entry=$featured}{/if}
        {if $news}{include file="file:`$news.template`" section=$news.vars}{/if}
    </div>
</section>
{/if}

{$activity = $home_sections.activity|default:null}
{$documents = $home_sections.documents|default:null}
{if $activity || $documents}
<div class="content home-block home-pub{if $activity && $documents} has-both{/if}">
    {if $activity}{include file="file:`$activity.template`" section=$activity.vars}{/if}
    {if $documents}{include file="file:`$documents.template`" section=$documents.vars}{/if}
</div>
{/if}

{$gallery = $home_sections.gallery|default:null}
{if $gallery}{include file="file:`$gallery.template`" section=$gallery.vars}{/if}

{if $home_links}
{include file='Home/_links.tpl' links=$home_links large=$home_links_large}
{else}
<div class="pb-48"></div>
{/if}
{/block}
