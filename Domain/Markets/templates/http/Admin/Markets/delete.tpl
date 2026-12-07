{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}/{$entity->id}">← {$entity->name|escape}</a></p>
    <h1 class="admin-page-title">Apagar feira</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->name|escape}», com as suas datas e bancas. Ainda não tem candidaturas.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
