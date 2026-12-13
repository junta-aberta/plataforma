{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Cemitério</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Horários, informação e, onde a junta o permite, a pesquisa de onde está sepultada uma pessoa.</p>
    </div>

    {if $searchable}
    <section aria-labelledby="cemetery-search" class="mt-32 max-w-prose">
        <h2 id="cemetery-search" class="text-xl-bold">Onde está sepultado</h2>
        <form method="get" action="/cemiterio" class="mt-16 flex flex-wrap items-end gap-16" role="search">
            <div class="field-group">
                <label for="cemetery-name" class="field-label">Nome da pessoa</label>
                <input type="search" id="cemetery-name" name="nome" value="{$query|escape}" class="field" autocomplete="off" maxlength="100">
            </div>
            <button type="submit" class="button">Procurar</button>
        </form>
        {if $limited}
        <p role="status" class="mt-24 callout is-danger">Fez muitas pesquisas seguidas. Tente de novo dentro de uma hora, ou contacte a junta.</p>
        {elseif $results !== null}
        <div role="status" class="mt-24">
            {if $results}
            <p class="text-s-regular text-neutral-800">{if count($results) == 1}1 resultado{else}{count($results)} resultados{/if} para «{$query|escape}».</p>
            <ul class="mt-16 flex flex-col gap-16 list-none">
                {foreach $results as $result}
                <li class="panel">
                    <p class="text-m-semibold">{$result.name|escape}{if $result.years} <span class="text-m-regular text-neutral-800">({$result.years|escape})</span>{/if}</p>
                    <p class="mt-8 text-m-regular">{$result.cemetery|escape} · {$result.plot|escape}</p>
                </li>
                {/foreach}
            </ul>
            {else}
            <p class="text-m-regular">Não encontrámos ninguém com «{$query|escape}». Escreva pelo menos o nome e um apelido, ou contacte a junta.</p>
            {/if}
        </div>
        {/if}
    </section>
    {/if}

    {foreach $cemeteries as $cemetery}
    <section aria-labelledby="cemetery-{$cemetery->id}" class="mt-48 max-w-prose">
        <h2 id="cemetery-{$cemetery->id}" class="text-xl-bold">{$cemetery->name|escape}</h2>
        {if $cemetery->address}
        <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
            <dt class="font-semibold">Morada</dt>
            <dd>{$cemetery->address|escape}</dd>
        </dl>
        {/if}
        {if $cemetery_hours[$cemetery->id].set || $cemetery_hours[$cemetery->id].note}
        <h3 class="mt-24 text-m-bold">Horário</h3>
        <div class="mt-8 flex flex-col gap-8 text-m-regular">
            {include file='shared/_opening_hours.tpl' hours=$cemetery_hours[$cemetery->id] list_class='grid grid-cols-[auto_1fr] gap-x-16 gap-y-8 [&_dt]:font-semibold'}
        </div>
        {/if}
        {if $cemetery->description}
        <div class="mt-16 text-m-regular">{Content->paragraphs text=$cemetery->description}</div>
        {/if}
    </section>
    {foreachelse}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há informação sobre o cemitério.</p>
    {/foreach}
    {foreach $cemetery_json_ld as $json_ld}
    <script type="application/ld+json">{$json_ld nofilter}</script>
    {/foreach}
</div>
{/block}
