{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Cemitérios</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar cemitério</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->name|escape}». Ainda não tem sepulturas registadas.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
