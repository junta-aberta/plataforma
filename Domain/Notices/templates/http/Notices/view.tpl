{block name='content'}
<article class="content py-48">
    <p class="text-s-regular"><a href="/avisos">← Avisos</a></p>
    {if $notice->urgent}<p class="mt-16 text-s-bold text-danger-700">Aviso urgente</p>{/if}
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$notice->title|escape}</h1>
    {if $notice->starts_at || $notice->ends_at}
    <p class="mt-8 text-s-regular text-neutral-800">
        {if $notice->starts_at}Desde <time datetime="{Content->isoDate value=$notice->starts_at}">{Content->date value=$notice->starts_at format='datetime'}</time>{/if}{if $notice->starts_at && $notice->ends_at} · {/if}{if $notice->ends_at}Até <time datetime="{Content->isoDate value=$notice->ends_at}">{Content->date value=$notice->ends_at format='datetime'}</time>{/if}
    </p>
    {/if}
    <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">
        {Content->paragraphs text=$notice->body}
    </div>
</article>
{/block}
