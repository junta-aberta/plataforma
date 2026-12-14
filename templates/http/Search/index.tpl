{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Pesquisa</h1>

    <form method="get" action="/pesquisa" role="search" class="mt-24 flex flex-wrap items-end gap-16">
        <div class="field-group flex-1 min-w-[240px] max-w-[480px]">
            <label for="search-text" class="field-label">Pesquisar no site</label>
            <input type="search" id="search-text" name="q" value="{$search_text|escape}" class="field" maxlength="200">
        </div>
        {if count($types) > 1}
        <div class="field-group">
            <label for="search-type" class="field-label">Tipo</label>
            <select id="search-type" name="tipo" class="field field-select">
                <option value="">Tudo</option>
                {foreach $types as $key => $label}
                <option value="{$key|escape}"{if $key == $type} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        {/if}
        <button type="submit" class="button">Pesquisar</button>
    </form>

    <div role="status" class="mt-32">
        {if $too_short}
        <p class="text-m-regular text-neutral-800">Escreva pelo menos duas letras.</p>
        {elseif $search_text && !$groups}
        <p class="text-m-regular text-neutral-800">Não encontrámos nada com «{$search_text|escape}»{if $type} em {$types[$type]|escape}{/if}.</p>
        {elseif $groups}
        <p class="sr-only">Resultados para «{$search_text|escape}».</p>
        {/if}
    </div>

    {foreach $groups as $key => $group}
    <section aria-labelledby="search-{$key|escape}" class="mt-32">
        <h2 id="search-{$key|escape}" class="text-xl-bold">{$group.label|escape}</h2>
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $group.results as $result}
            <li>
                <a href="{$result.url|escape}" class="text-l-bold">{$result.title|escape}</a>
                {if $result.date}<p class="mt-8 text-s-regular text-neutral-700">{Content->date value=$result.date}</p>{/if}
                {if $result.excerpt}<p class="mt-8 text-m-regular text-neutral-800">{$result.excerpt|escape}</p>{/if}
            </li>
            {/foreach}
        </ul>
        {if !$type && count($group.results) >= $per_type}
        <p class="mt-16"><a href="/pesquisa?q={$search_text|escape:'url'}&amp;tipo={$key|escape:'url'}" class="link-standalone text-m-semibold">Mais resultados em {$group.label|escape}</a></p>
        {/if}
    </section>
    {/foreach}
</div>
{/block}
