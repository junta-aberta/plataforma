{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-end justify-between gap-16">
        <div class="max-w-prose">
            <h1 class="text-2xl-bold text-neutral-900">Dar e receber</h1>
            <p class="mt-8 text-m-regular text-neutral-800">Objetos que ainda servem, oferecidos por vizinhos da freguesia. Tudo é dado, nada se vende. Para pedir um objeto ou oferecer outro, entre com a sua conta.</p>
        </div>
        <a href="/dar-e-receber/oferecer" class="button">Oferecer um objeto</a>
    </div>

    <nav aria-label="Categorias" class="mt-32">
        <ul class="flex flex-wrap gap-8 list-none text-s-regular">
            <li><a href="/dar-e-receber" class="tag"{if !$category} aria-current="page"{/if}>Todas</a></li>
            {foreach $categories as $value => $label}
            <li><a href="/dar-e-receber?categoria={$value}" class="tag"{if $category == $value} aria-current="page"{/if}>{$label|escape}</a></li>
            {/foreach}
        </ul>
    </nav>

    {if $items}
    <ul class="mt-32 grid gap-24 md:grid-cols-2 xl:grid-cols-3 list-none">
        {foreach $items as $item}
        <li class="panel flex flex-col gap-8">
            {if $item->image_path}{Images->img row=$item sizes='(min-width: 1280px) 400px, (min-width: 768px) 50vw, 100vw' class='w-full aspect-[4/3] object-cover rounded' decorative=true}{/if}
            <h2 class="text-l-bold"><a href="/dar-e-receber/{$item->id}">{$item->title|escape}</a></h2>
            <p class="text-s-regular text-neutral-800">{$item->categoryLabel()|escape}{if $item->place} · {$item->place|escape}{/if}{if $item->status == 'reserved'} · <span class="text-s-semibold">Reservado</span>{/if}</p>
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">{if $category}Não há objetos nesta categoria.{else}Ainda não há objetos oferecidos. Seja o primeiro!{/if}</p>
    {/if}
</div>
{/block}
