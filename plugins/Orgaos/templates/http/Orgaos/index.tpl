{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Órgãos da freguesia</h1>
    {if $term}
    <p class="mt-8 text-m-regular text-neutral-800">Mandato {$term->name|escape}{if !$is_current} (anterior){/if}.</p>

    {foreach $orgaos as $key => $label}
    {if $groups[$key]}
    <section aria-labelledby="orgao-{$key}" class="mt-48">
        <h2 id="orgao-{$key}" class="text-xl-bold">{$label|escape}</h2>
        <ul class="mt-24 grid gap-24 md:grid-cols-2 xl:grid-cols-3 list-none">
            {foreach $groups[$key] as $member}
            <li class="panel flex gap-16 items-start">
                {if $member->photo_path}
                <img src="/{$member->photo_path|escape}" alt="" width="80" height="96" class="w-80 h-96 object-cover rounded shrink-0">
                {/if}
                <div>
                    <p class="text-l-bold">{$member->name|escape}</p>
                    <p class="text-m-semibold text-neutral-800">{$member->role|escape}</p>
                    {if $member->party}<p class="mt-8 text-s-regular text-neutral-700">{$member->party|escape}</p>{/if}
                    {if $member->responsibilities}<p class="mt-8 text-s-regular text-neutral-800">Pelouros: {$member->responsibilities|escape}</p>{/if}
                </div>
            </li>
            {/foreach}
        </ul>
    </section>
    {/if}
    {/foreach}
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">A composição dos órgãos ainda não foi publicada.</p>
    {/if}

    {if count($terms) > 1}
    <nav aria-labelledby="orgaos-terms" class="mt-48">
        <h2 id="orgaos-terms" class="text-l-bold">Mandatos</h2>
        <ul class="mt-16 flex flex-wrap gap-16 list-none">
            {foreach $terms as $item}
            <li><a href="/orgaos?mandato={$item->id}"{if $term && $item->id == $term->id} aria-current="page"{/if}>{$item->name|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}
</div>
{/block}
