{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Páginas</h1>
    {if $pages}
    <ul class="mt-32 flex flex-col gap-16 list-none">
        {foreach $pages as $page}
        <li><a href="/paginas/{$page->slug|escape}" class="text-l-semibold">{$page->title|escape}</a></li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">Ainda não há páginas publicadas.</p>
    {/if}
</div>
{/block}
