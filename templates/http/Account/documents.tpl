{* "Os meus documentos": the documents the junta issued for the account
   ($documents, AccountDocuments), newest first, each with its PDF. *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/balcao">← Balcão digital</a></p>
    <h1 class="mt-16 text-2xl-bold text-neutral-900">Os meus documentos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os atestados e as declarações que a junta emitiu para si. Cada documento tem um código para quem o recebe confirmar que é verdadeiro.</p>
    {if $documents}
    <ul class="mt-32 news-rows max-w-prose">
        {foreach $documents as $document}
        <li class="news-row">
            <div class="news-row-text">
                <h2 class="news-row-title"><a href="{$document.url|escape}">{$document.title|escape}</a></h2>
                <p class="news-row-date">{if $document.reference}{$document.reference|escape} · {/if}Emitido a <time datetime="{Content->isoDate value=$document.issued_at}">{Content->date value=$document.issued_at}</time> · PDF</p>
            </div>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há documentos emitidos para si.</p>
    {/if}
</div>
{/block}
