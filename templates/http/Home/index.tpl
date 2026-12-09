{* Public home page of the tenant: what the resident comes to do.

   From the top: urgent information ($home_regions.alert, full width), the
   junta's other hours and closures of the next week ($special_days,
   Home/_special_days.tpl, never before an urgent notice), the main
   tasks of the enabled modules ($home_tasks, HomeTasks) with the search, the
   next days in the freguesia ($upcoming_days, UpcomingDays), the highlights
   ($home_regions.wide), then news and documents ($home_regions.main) beside the
   useful contacts ($home_regions.aside). The name, coat of arms, opening hours
   and contacts are in the header and footer of the layout, never repeated here.

   In the style "photo" ($site_theme) the title and the search go over the
   cover photo of the freguesia (on the primary colour without one), in a panel
   of the primary colour, so the contrast never depends on the photo; the rest
   of the page is the same in every style. *}
{block name='content'}
{foreach $home_regions.alert as $section}
{include file="file:`$section.template`" section=$section.vars}
{/foreach}
{if $special_days}{include file='Home/_special_days.tpl' notices=$special_days}{/if}

{capture name='home_head'}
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
{/capture}

{if $site_theme === 'photo'}
<div class="home-hero{if !$tenant->cover_path} has-no-cover{/if}">
    {if $tenant->cover_path}{Images->img row=$tenant prefix='cover' sizes='100vw' class='home-hero-image' eager=true}{/if}
    <div class="content home-hero-inner">
        <div class="home-hero-panel">
            {$smarty.capture.home_head nofilter}
        </div>
    </div>
</div>
{/if}

{if $site_theme !== 'photo' || $home_tasks}
<section aria-labelledby="home-tasks" class="home-tasks">
    <div class="content home-tasks-inner">
        {if $site_theme !== 'photo'}
        <div class="home-tasks-head">
            {$smarty.capture.home_head nofilter}
        </div>
        {/if}
        {if $home_tasks}
        <ul class="task-grid">
            {foreach $home_tasks as $task}
            <li>
                <a href="{$task.url|escape}" class="task-card">
                    <span class="task-card-icon">{include file='shared/_icon.tpl' name=$task.icon size=34}</span>
                    <span class="task-card-text">
                        <span class="task-card-title">{$task.label|escape}</span>
                        <span class="task-card-description">{$task.description|escape}</span>
                    </span>
                </a>
            </li>
            {/foreach}
        </ul>
        {/if}
    </div>
</section>
{/if}

{if $upcoming_days}
<section aria-labelledby="home-upcoming" class="home-upcoming">
    <div class="content home-band-inner">
        <div class="section-head">
            <h2 id="home-upcoming" class="section-title">Próximos dias na freguesia</h2>
            {if $features.events}<a href="/agenda" class="section-head-link">Ver a agenda completa</a>{/if}
        </div>
        <ol class="upcoming-list">
            {foreach $upcoming_days as $item}
            <li class="upcoming-item upcoming-{$item.kind}">
                <time datetime="{Content->isoDate value=$item.starts_at}" class="upcoming-date">
                    <span class="upcoming-day">{Content->date value=$item.starts_at format='day'}</span>
                    <span class="upcoming-month">{Content->date value=$item.starts_at format='month'}</span>
                </time>
                <p class="upcoming-kind">{$item.kind_label|escape}</p>
                <h3 class="upcoming-title"><a href="{$item.url|escape}">{$item.title|escape}</a></h3>
                <p class="upcoming-details">{Content->dayTimes start=$item.starts_at end=$item.ends_at}{if $item.place} · {$item.place|escape}{/if}</p>
            </li>
            {/foreach}
        </ol>
    </div>
</section>
{/if}

{foreach $home_regions.wide as $section}
{include file="file:`$section.template`" section=$section.vars}
{/foreach}

{if $home_regions.main || $home_regions.aside}
<div class="content home-columns{if $home_regions.aside} has-aside{/if}">
    <div class="home-main">
        {foreach $home_regions.main as $section}
        {include file="file:`$section.template`" section=$section.vars}
        {/foreach}
    </div>
    {if $home_regions.aside}
    <div class="home-aside">
        {foreach $home_regions.aside as $section}
        {include file="file:`$section.template`" section=$section.vars}
        {/foreach}
    </div>
    {/if}
</div>
{else}
<div class="pb-48"></div>
{/if}
{/block}
