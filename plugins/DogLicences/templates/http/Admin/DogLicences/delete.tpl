{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}/{$entity->id}">← Licença {$entity->code()|escape}</a></p>
    <h1 class="admin-page-title">Apagar licença</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar a licença {$entity->code()|escape} de {$entity->dog_name|escape} ({$entity->name|escape}). Não é possível recuperá-la. Se a licença foi averbada no SIAC, corrija-a também lá.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
