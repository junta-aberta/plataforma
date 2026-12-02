{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Ruas da freguesia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A lista das ruas da freguesia, com os códigos postais.</p>

    <form method="get" action="/ruas" role="search" class="mt-24 flex flex-wrap items-end gap-16">
        <div class="field-group min-w-[240px]">
            <label for="streets-search" class="field-label">Procurar uma rua</label>
            <input type="search" id="streets-search" name="q" value="{$search_text|escape}" class="field" maxlength="100">
        </div>
        <button type="submit" class="button">Procurar</button>
    </form>

    <p role="status" class="mt-24 text-m-regular text-neutral-800">{if $search_text}{$total} {if $total == 1}rua encontrada{else}ruas encontradas{/if} com «{$search_text|escape}».{elseif !$total}Ainda não há ruas na lista.{/if}</p>

    {if count($groups) > 1}
    <nav aria-label="Índice alfabético" class="mt-16">
        <ul class="flex flex-wrap gap-8 list-none">
            {foreach $groups as $initial => $streets}
            <li><a href="#ruas-{$initial|escape}" class="text-m-semibold">{$initial|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}

    {foreach $groups as $initial => $streets}
    <section aria-labelledby="ruas-{$initial|escape}" class="mt-32">
        <h2 id="ruas-{$initial|escape}" class="text-xl-bold">{$initial|escape}</h2>
        <ul class="mt-8 grid gap-x-32 gap-y-8 sm:grid-cols-2 lg:grid-cols-3 list-none text-m-regular">
            {foreach $streets as $street}
            <li>{$street->name|escape}{if $street->postal_code} <span class="text-neutral-800">· {$street->postal_code|escape}</span>{/if}{if $street->locality} <span class="text-s-regular text-neutral-700">({$street->locality|escape})</span>{/if}</li>
            {/foreach}
        </ul>
    </section>
    {/foreach}
</div>
{/block}
