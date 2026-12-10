{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Atividade da junta</a></p>
    <h1 class="admin-page-title">Apagar trabalho</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->title|escape}»{if $entity->image_path}, com a fotografia{/if}. Deixa de aparecer no site e não é possível recuperá-lo. Se só o quer tirar do site por agora, desmarque antes «Visível no site».</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
