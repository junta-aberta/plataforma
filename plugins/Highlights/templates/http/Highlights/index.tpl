{* Every highlight on the site, in the junta's order (Highlights::index()):
   the label, the title (the link) and its sentence, with the photo when it
   has one. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Destaques</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O que a junta quer que saiba agora: campanhas, obras, serviços e prazos.</p>
    {if $highlights}
    <ul class="mt-32 divided-list is-loose">
        {foreach $highlights as $item}
        <li class="highlight-list-item{if $item->cover()} has-image{/if}">
            {Images->img of=$item sizes='(min-width: 768px) 280px, 100vw' class='highlight-list-image' decorative=true}
            <div class="highlight-list-text">
                {if $item->label}<p class="home-kicker">{$item->label|escape}</p>{/if}
                <h2 class="highlight-list-title"><a href="{$item->link_url|escape}"{if $item->isExternal()} rel="noopener noreferrer"{/if}>{$item->title|escape}</a></h2>
                {if $item->subtitle}<p>{$item->subtitle|escape}</p>{/if}
            </div>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">De momento não há destaques.</p>
    {/if}
</div>
{/block}
