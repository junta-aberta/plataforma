{* Home page: the latest work of the junta ($section.entries), as rows like
   the news. *}
<section aria-labelledby="home-activity" class="home-news">
    <h2 id="home-activity" class="section-title">O que a junta tem feito</h2>
    <ul class="news-rows">
        {foreach $section.entries as $entry}
        <li class="news-row">
            <div class="news-row-text">
                <h3 class="news-row-title"><a href="/atividade/{$entry->id}">{$entry->title|escape}</a></h3>
                <p class="news-row-date">{$entry->categoryLabel()|escape} · <time datetime="{Content->isoDate value=$entry->done_on}">{Content->date value=$entry->done_on}</time>{if $entry->place} · {$entry->place|escape}{/if}</p>
            </div>
        </li>
        {/foreach}
    </ul>
    <p><a href="/atividade" class="more-link">Toda a atividade da junta{include file='shared/_icon.tpl' name='arrow' size=18}</a></p>
</section>
