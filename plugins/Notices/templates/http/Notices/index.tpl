{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Avisos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Informações da junta em vigor: cortes, obras, alterações ao atendimento.</p>
    {if $notices}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $notices as $notice}
        <li class="{if $notice->urgent}callout is-danger{else}border-b-2 border-neutral-200 pb-24{/if}">
            <article>
                {if $notice->urgent}<p class="text-s-bold text-danger-700">Urgente</p>{/if}
                <h2 class="text-xl-bold"><a href="/avisos/{$notice->id}">{$notice->title|escape}</a></h2>
                {include file="file:`$smarty.current_dir`/_when.tpl"}
            </article>
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">De momento não há avisos.</p>
    {/if}
</div>
{/block}
