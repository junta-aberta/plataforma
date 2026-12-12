{* Every notice of the next days (Home::notices(), NoticeStrip), linked from
   the strip of the home page: urgent notices, outages under way or about to
   start, and the junta's closures and other hours of the next week. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Avisos para os próximos dias</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Avisos urgentes, cortes previstos e dias em que a junta tem outro horário ou está encerrada.</p>
    {if $notices}
    <div class="mt-32 notice-strip-page">
        {include file='Home/_notice_list.tpl' notices=$notices heading='h2'}
    </div>
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">De momento não há avisos para os próximos dias.</p>
    {/if}
</div>
{/block}
