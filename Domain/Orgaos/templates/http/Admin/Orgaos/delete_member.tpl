{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Mandato</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar membro</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai retirar {$member->name|escape} ({$member->role|escape}) deste mandato. Os outros mandatos não mudam.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
