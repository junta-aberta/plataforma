{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Ruas</a></p>
    <h1 class="admin-page-title">Apagar rua</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai retirar «{$entity->name|escape}» da lista de ruas. As moradas já escritas nas ocorrências e nos atestados não mudam.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
