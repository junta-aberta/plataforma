{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/inventario/{$entity->id}">← {$entity->name|escape}</a></p>
    <h1 class="admin-page-title">Apagar bem</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->name|escape}» (n.º {$entity->reference()}), com o histórico e a fotografia. Use-o só para corrigir um registo feito por engano: um bem que sai da freguesia é abatido (edite-o e mude o estado para «Abatido»), e fica no inventário.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
