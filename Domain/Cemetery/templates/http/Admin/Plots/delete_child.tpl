{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Sepultura</a></p>
    <h1 class="mt-16 text-2xl-bold">{$title_text|escape}</h1>
    <p class="mt-16 max-w-prose text-m-regular">{$message|escape}</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
