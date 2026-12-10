{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Destaques</a></p>
    <h1 class="admin-page-title">Apagar destaque</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o destaque «{$entity->title|escape}» e a sua fotografia. Deixa de aparecer na página inicial e não é possível recuperá-lo.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
