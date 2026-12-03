{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Notícias</h1>
    {if $items}
    <ul class="mt-32 flex flex-col gap-32 list-none">
        {foreach $items as $item}
        <li>{include file="file:`$smarty.current_dir`/_item.tpl" item=$item heading='h2'}</li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">Ainda não há notícias publicadas.</p>
    {/if}
</div>
{/block}
