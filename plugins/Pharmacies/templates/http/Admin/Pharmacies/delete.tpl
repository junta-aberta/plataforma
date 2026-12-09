{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Farmácias de serviço</a></p>
    <h1 class="admin-page-title">Apagar farmácia</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->name|escape}» e todos os seus turnos. Deixa de aparecer no site e não é possível recuperá-la.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
