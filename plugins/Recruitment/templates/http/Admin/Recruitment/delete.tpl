{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Recrutamento</a></p>
    <h1 class="admin-page-title">Apagar procedimento concursal</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o procedimento «{$entity->title|escape}», com todos os seus documentos. Deixa de aparecer no site e não é possível recuperá-lo. Para o manter no site, pode antes marcá-lo como concluído ou cancelado.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
