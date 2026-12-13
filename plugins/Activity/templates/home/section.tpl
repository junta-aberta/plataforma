{* What the junta has done, on the home page ($section.entries, the latest
   three): the title, the category and the day. *}
<section aria-labelledby="home-activity" class="home-pub-block">
    {include file='shared/_section_head.tpl' id='home-activity' title='O que a junta tem feito' url='/atividade' link='Ver mais'}
    <ul class="divided-list is-compact home-rows">
        {foreach $section.entries as $entry}
        <li class="home-row">
            <span class="home-row-check" aria-hidden="true">{include file='shared/_icon.tpl' name='check' size=15}</span>
            <div>
                <a href="/atividade/{$entry->id}" class="home-item-title">{$entry->title|escape}</a>
                <p class="home-item-meta">{$entry->categoryLabel()|escape} · <time datetime="{Content->isoDate value=$entry->done_on}">{Content->date value=$entry->done_on format='dayMonth'}</time></p>
            </div>
        </li>
        {/foreach}
    </ul>
</section>
