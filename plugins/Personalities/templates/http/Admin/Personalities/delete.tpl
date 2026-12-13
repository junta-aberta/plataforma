{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Personalidades</a></p>
    <h1 class="admin-page-title">Apagar personalidade</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->name|escape}»{if $entity->cover()}, com a fotografia{/if}. Deixa de aparecer no site e não é possível recuperá-la. Se só a quer tirar do site por agora, desmarque antes «Visível no site».</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
