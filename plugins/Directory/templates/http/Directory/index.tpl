{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Diretório</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Contactos de emergência e úteis, saúde, farmácias, escolas, instituições e associações da freguesia.</p>

    {if count($present) > 1}
    <nav aria-label="Categorias" class="mt-24">
        <ul class="flex flex-wrap gap-16 list-none">
            <li><a href="/diretorio" class="text-m-semibold"{if !$category} aria-current="page"{/if}>Todas</a></li>
            {foreach $present as $key}
            <li><a href="/diretorio?categoria={$key|escape}" class="text-m-semibold"{if $key == $category} aria-current="page"{/if}>{$categories[$key]|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
    {/if}

    {foreach $groups as $key => $entries}
    <section aria-labelledby="directory-{$key|escape}" class="mt-48">
        <h2 id="directory-{$key|escape}" class="text-xl-bold">{$categories[$key]|escape}</h2>
        <ul class="mt-16 grid gap-24 md:grid-cols-2 xl:grid-cols-3 list-none">
            {foreach $entries as $entry}
            <li class="panel">{include file='Directory/_entry.tpl' entry=$entry}</li>
            {/foreach}
        </ul>
    </section>
    {foreachelse}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há contactos no diretório.</p>
    {/foreach}
</div>
{/block}
