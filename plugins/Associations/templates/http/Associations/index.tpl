{* Associations and institutions: the filter by kind (links, only the kinds
   with associations), the map of the freguesia with the seats that have a
   point (only with the map and JavaScript; the cards have the same) and the
   cards, in the junta's order. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Associações e instituições</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os clubes, as coletividades e as instituições da freguesia: o que fazem e como os contactar.</p>

    {if $kinds|count > 1}
    <nav aria-label="Tipos de associações" class="mt-24">
        <ul class="news-categories">
            <li><a href="/associacoes" class="news-category-chip"{if !$kind} aria-current="page"{/if}>Todas</a></li>
            {foreach $kinds as $key => $definition}
            <li><a href="/associacoes?tipo={$definition.slug|escape}" class="news-category-chip"{if $kind === $key} aria-current="page"{/if}>{$definition.label|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}

    {if $street_map|default:null}
    <section aria-labelledby="associations-map" class="mt-32 places-map">
        <h2 id="associations-map" class="sr-only">Mapa das sedes</h2>
        {include file='shared/_street_map.tpl' readonly=true}
    </section>
    {/if}

    {if $associations}
    <ul class="associations-grid">
        {foreach $associations as $association}
        {include file='Associations/_card.tpl' association=$association eager=($association@index < 3)}
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {elseif $kind}
    <p class="mt-32 text-m-regular text-neutral-800">Não há associações deste tipo. <a href="/associacoes">Ver todas</a>.</p>
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há associações nem instituições.</p>
    {/if}
</div>
{/block}
