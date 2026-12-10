{block name='content'}
<div class="flex flex-col gap-16">
    <div>
        <p class="admin-breadcrumb"><a href="{$content_url}?estado=lixo">Lixo</a> <span aria-hidden="true" class="admin-muted">›</span></p>
        <h1 class="admin-page-title">Apagar notícia de vez</h1>
    </div>
    <p class="max-w-prose">Vai apagar de vez a notícia «{$entity->title|escape}»{if $entity->cover()}, com as fotografias{/if}. Não é possível recuperá-la.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
