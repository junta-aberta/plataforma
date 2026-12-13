{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Feiras e mercados</h1>
        <p class="mt-8 text-m-regular text-neutral-800">As feiras e os mercados que a junta organiza: quando e onde são e, para quem quer vender, como se candidatar a uma banca.</p>
    </div>
    {if $markets}
    <ul class="mt-32 card-grid is-wide">
        {foreach $markets as $market}
        <li class="content-card is-framed">
            <div class="content-card-body">
                <h2 class="content-card-title"><a href="/feiras/{$market->slug|escape}">{$market->name|escape}</a></h2>
                <p class="content-card-text">{$market->summary|escape}</p>
                {if isset($next_dates[$market->id])}
                <p><span class="font-semibold">Próxima:</span> <time datetime="{Content->isoDate value=$next_dates[$market->id]->starts_at}">{Content->period start=$next_dates[$market->id]->starts_at end=$next_dates[$market->id]->ends_at}</time></p>
                {elseif $market->schedule}
                <p>{$market->schedule|escape}</p>
                {/if}
                {if $market->place}<p class="content-card-meta">{$market->place|escape}</p>{/if}
                {if $market->acceptsApplications($today)}<p><span class="status-badge is-success">Candidaturas abertas</span></p>{/if}
            </div>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">De momento não há feiras publicadas.</p>
    {/if}
</div>
{/block}
