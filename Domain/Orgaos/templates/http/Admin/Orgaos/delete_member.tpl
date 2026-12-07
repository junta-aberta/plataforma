{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Mandato</a></p>
    <h1 class="admin-page-title">Apagar membro</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai retirar {$member->name|escape} ({$member->role|escape}) deste mandato. Os outros mandatos não mudam.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
