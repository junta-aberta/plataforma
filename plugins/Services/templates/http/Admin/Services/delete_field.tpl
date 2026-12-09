{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$service_url}">← Serviço</a></p>
    <h1 class="admin-page-title">Apagar pergunta</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai retirar «{$field->label|escape}» do formulário. Os pedidos já feitos mantêm a resposta.</p>
    <form method="post" action="" class="mt-32 flex flex-wrap gap-16">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        <button type="submit" class="button button-danger">Apagar</button>
        <a href="{$service_url}" class="button button-secondary">Cancelar</a>
    </form>
</div>
{/block}
