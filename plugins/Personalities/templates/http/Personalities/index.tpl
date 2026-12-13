{* Personalities: the filter by area (links, only the areas with people) and
   the cards, in the junta's order: the photo, the area, the name (a link
   only with a biography), the years and who they were. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Personalidades</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As pessoas que marcaram a freguesia: quem foram e o que deixaram.</p>

    {if $kinds|count > 1}
    <nav aria-label="Áreas das personalidades" class="mt-24">
        <ul class="news-categories">
            <li><a href="/personalidades" class="news-category-chip"{if !$kind} aria-current="page"{/if}>Todas</a></li>
            {foreach $kinds as $key => $definition}
            <li><a href="/personalidades?tipo={$definition.slug|escape}" class="news-category-chip"{if $kind === $key} aria-current="page"{/if}>{$definition.label|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}

    {if $people}
    <ul class="personalities-grid">
        {foreach $people as $person}
        <li class="personality-card" id="{$person->anchor()|escape}">
            {if $person->cover()}{Images->img of=$person sizes='(min-width: 1280px) 290px, (min-width: 768px) 33vw, 50vw' class='personality-card-photo' decorative=true eager=($person@index < 4)}{/if}
            <p class="kicker">{$person->kindLabel()|escape}</p>
            <h2 class="personality-card-title">{if $person->hasPage()}<a href="{$person->url()|escape}">{$person->name|escape}</a>{else}{$person->name|escape}{/if}</h2>
            {if $person->years()}<p class="personality-card-years"><span aria-hidden="true">{$person->years()|escape}</span><span class="sr-only">{$person->yearsSpoken()|escape}</span></p>{/if}
            {if $person->summary}<p class="personality-card-text">{$person->summary|escape}</p>{/if}
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {elseif $kind}
    <p class="mt-32 text-m-regular text-neutral-800">Não há personalidades nesta área. <a href="/personalidades">Ver todas</a>.</p>
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há personalidades.</p>
    {/if}
</div>
{/block}
