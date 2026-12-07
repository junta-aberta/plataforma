{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Sepultura</a></p>
    <h1 class="admin-page-title">{$title_text|escape}</h1>
    <p class="mt-16 max-w-prose text-m-regular">{$message|escape}</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
