{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Agenda</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar evento</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o evento «{$entity->title|escape}». Deixa de aparecer na agenda e não é possível recuperá-lo.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
