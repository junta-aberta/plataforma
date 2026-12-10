{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Reuniões e sessões</a></p>
    <h1 class="admin-page-title">Apagar reunião ou sessão</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar a {$entity->titleInSentence()|escape} de {Content->date value=$entity->starts_at}, com a convocatória, a ata e os outros documentos. Deixa de aparecer no site e não é possível recuperá-la. Se não se realizou, pode antes marcá-la como cancelada.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
