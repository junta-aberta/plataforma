{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/cemiterio/sepulturas/{$entity->id}">← {$entity->label()|escape}</a></p>
    <h1 class="admin-page-title">Apagar sepultura</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->label()|escape}». Não tem concessões nem inumações registadas.</p>
    <form method="post" action="" class="mt-32 flex flex-wrap gap-16">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        <button type="submit" class="button button-danger">Apagar</button>
        <a href="/gestao/cemiterio/sepulturas/{$entity->id}" class="button button-secondary">Cancelar</a>
    </form>
</div>
{/block}
