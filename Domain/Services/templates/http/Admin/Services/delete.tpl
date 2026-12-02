{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}/{$entity->id}">← {$entity->title|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar serviço</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$entity->title|escape}» e as perguntas do seu formulário. Ainda não tem pedidos.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
