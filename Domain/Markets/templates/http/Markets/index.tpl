{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Feiras e mercados</h1>
        <p class="mt-8 text-m-regular text-neutral-800">As feiras e os mercados que a junta organiza: quando e onde são e, para quem quer vender, como se candidatar a uma banca.</p>
    </div>
    {if $markets}
    <ul class="mt-32 grid gap-24 md:grid-cols-2 list-none">
        {foreach $markets as $market}
        <li class="panel flex flex-col gap-8">
            <h2 class="text-l-bold"><a href="/feiras/{$market->slug|escape}">{$market->name|escape}</a></h2>
            <p class="text-m-regular">{$market->summary|escape}</p>
            {if isset($next_dates[$market->id])}
            <p class="text-m-regular"><span class="font-semibold">Próxima:</span> <time datetime="{Content->isoDate value=$next_dates[$market->id]->starts_at}">{Content->period start=$next_dates[$market->id]->starts_at end=$next_dates[$market->id]->ends_at}</time></p>
            {elseif $market->schedule}
            <p class="text-m-regular">{$market->schedule|escape}</p>
            {/if}
            {if $market->place}<p class="text-s-regular text-neutral-800">{$market->place|escape}</p>{/if}
            {if $market->acceptsApplications($today)}<p class="text-s-semibold">Candidaturas abertas</p>{/if}
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">De momento não há feiras publicadas.</p>
    {/if}
</div>
{/block}
