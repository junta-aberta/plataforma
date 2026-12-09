{* The published news; the tenant's categories as filters (?categoria=<slug>),
   when it has any. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">{if $current_category}Notícias: {$current_category->name|escape}{else}Notícias{/if}</h1>
    {if $categories}
    <nav aria-label="Categorias das notícias" class="mt-24">
        <ul class="news-categories">
            <li><a href="/noticias" class="news-category-chip"{if !$current_category} aria-current="page"{/if}>Todas</a></li>
            {foreach $categories as $category}
            <li><a href="/noticias?categoria={$category->slug|escape}" class="news-category-chip"{if $current_category && $current_category->id == $category->id} aria-current="page"{/if}>{$category->name|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}
    {if $items}
    <ul class="mt-32 flex flex-col gap-32 list-none">
        {foreach $items as $item}
        <li>{include file="file:`$smarty.current_dir`/_item.tpl" item=$item heading='h2'}</li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {elseif $current_category}
    <p class="mt-16 text-m-regular text-neutral-800">Ainda não há notícias publicadas nesta categoria.</p>
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">Ainda não há notícias publicadas.</p>
    {/if}
    <p class="mt-32 text-s-regular text-neutral-800">Para receber as notícias num leitor de feeds: <a href="/noticias.rss">feed RSS das notícias</a>.</p>
</div>
{/block}
