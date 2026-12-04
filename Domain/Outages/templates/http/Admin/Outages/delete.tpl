{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Cortes</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar corte</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o aviso de {$entity->kindLabel()|lower|escape} de {Content->period start=$entity->starts_at end=$entity->ends_at}.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
