{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Avisos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Informações da junta em vigor: cortes, obras, alterações ao atendimento.</p>
    {if $notices}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $notices as $notice}
        <li{if $notice->urgent} class="border-l-8 border-danger-700 bg-danger-50 p-16"{/if}>
            <article>
                {if $notice->urgent}<p class="text-s-bold text-danger-700">Urgente</p>{/if}
                <h2 class="text-xl-bold"><a href="/avisos/{$notice->id}">{$notice->title|escape}</a></h2>
                {if $notice->ends_at}<p class="mt-8 text-s-regular text-neutral-800">Em vigor até <time datetime="{Content->isoDate value=$notice->ends_at}">{Content->date value=$notice->ends_at format='datetime'}</time></p>{/if}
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
