{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Notícias</h1>
    {if $items}
    <ul class="mt-32 flex flex-col gap-32 list-none">
        {foreach $items as $item}
        <li>
            <article>
                <h2 class="text-xl-bold"><a href="/noticias/{$item->slug|escape}">{$item->title|escape}</a></h2>
                <p class="mt-8 text-s-regular text-neutral-700"><time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
                {if $item->summary}<p class="mt-8 text-m-regular text-neutral-800">{$item->summary|escape}</p>{/if}
            </article>
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">Ainda não há notícias publicadas.</p>
    {/if}
</div>
{/block}
