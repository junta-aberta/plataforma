{* The work done by the junta, the latest first, under the heading of its
   month; filters by category (links) and by month (a plain GET form, works
   without JavaScript). *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Atividade da junta</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O trabalho feito pela junta ao longo do ano: obras, limpeza e manutenção, apoios e eventos.</p>

    <nav aria-label="Categorias da atividade" class="mt-24">
        <ul class="news-categories">
            <li><a href="/atividade{if $month}?mes={$month|escape}{/if}" class="news-category-chip"{if !$category} aria-current="page"{/if}>Todas</a></li>
            {foreach $categories as $key => $definition}
            <li><a href="/atividade?categoria={$definition.slug|escape}{if $month}&amp;mes={$month|escape}{/if}" class="news-category-chip"{if $category === $key} aria-current="page"{/if}>{$definition.label|escape}</a></li>
            {/foreach}
        </ul>
    </nav>

    {if $months}
    <form method="get" action="/atividade" class="mt-24 flex flex-wrap items-end gap-16" aria-label="Escolher o mês">
        {if $category}<input type="hidden" name="categoria" value="{$categories[$category].slug|escape}">{/if}
        <div class="field-group">
            <label for="activity-month" class="field-label">Mês</label>
            <select id="activity-month" name="mes" class="field field-select">
                <option value="">Todos</option>
                {foreach $months as $key => $label}
                <option value="{$key|escape}"{if $key === $month} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <button type="submit" class="button button-secondary">Ver</button>
    </form>
    {/if}

    {if $groups}
    {foreach $groups as $key => $group}
    <section aria-labelledby="activity-{$key|escape}" class="mt-40">
        <h2 id="activity-{$key|escape}" class="text-xl-bold text-neutral-900">{$group.label|escape}</h2>
        <ul class="mt-24 flex flex-col gap-32 list-none">
            {foreach $group.entries as $entry}
            <li>{include file="file:`$smarty.current_dir`/_item.tpl" entry=$entry heading='h3'}</li>
            {/foreach}
        </ul>
    </section>
    {/foreach}
    {include file='shared/_pagination.tpl'}
    {elseif $filters}
    <p class="mt-32 text-m-regular text-neutral-800">Não há trabalho registado com estes filtros. <a href="/atividade">Ver toda a atividade</a>.</p>
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há trabalho registado.</p>
    {/if}
</div>
{/block}
