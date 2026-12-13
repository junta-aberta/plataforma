{* Places of interest: the filter by category (links, only the categories
   with places), the map of the freguesia with a pin for each place (only
   with the map and JavaScript; the list is the way to them without it) and
   the cards of the places, in the junta's order. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Locais de interesse</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O que ver e visitar na freguesia: o património, as igrejas e capelas, a natureza, os espaços de lazer e as festas.</p>

    {if $categories|count > 1}
    <nav aria-label="Categorias dos locais" class="mt-24">
        <ul class="news-categories">
            <li><a href="/locais" class="news-category-chip"{if !$category} aria-current="page"{/if}>Todos</a></li>
            {foreach $categories as $key => $definition}
            <li><a href="/locais?categoria={$definition.slug|escape}" class="news-category-chip"{if $category === $key} aria-current="page"{/if}>{$definition.label|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}

    {if $street_map|default:null}
    <section aria-labelledby="places-map" class="mt-32 places-map">
        <h2 id="places-map" class="sr-only">Mapa dos locais</h2>
        {include file='shared/_street_map.tpl' readonly=true}
    </section>
    {/if}

    {if $places}
    <ul class="mt-32 card-grid">
        {foreach $places as $place}
        <li class="content-card">
            {if $place->cover()}{Images->img of=$place sizes='(min-width: 1280px) 400px, (min-width: 768px) 50vw, 100vw' class='content-card-media' decorative=true eager=$place@first}{/if}
            <p class="kicker">{$place->categoryLabel()|escape}</p>
            <h2 class="content-card-title"><a href="{$place->url()|escape}">{$place->name|escape}</a></h2>
            {if $place->excerpt()}<p class="content-card-text">{$place->excerpt()|truncate:200:'…'|escape}</p>{/if}
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {elseif $category}
    <p class="mt-32 text-m-regular text-neutral-800">Não há locais nesta categoria. <a href="/locais">Ver todos os locais</a>.</p>
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há locais de interesse.</p>
    {/if}
</div>
{/block}
