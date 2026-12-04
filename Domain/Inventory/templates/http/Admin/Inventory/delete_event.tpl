{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Bem</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar registo</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o registo de {Content->date value=$event->happened_on format='date'} ({$event->kindLabel()|lower|escape}).</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
