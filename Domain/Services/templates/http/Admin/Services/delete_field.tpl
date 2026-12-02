{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$service_url}">← Serviço</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar pergunta</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai retirar «{$field->label|escape}» do formulário. Os pedidos já feitos mantêm a resposta.</p>
    <form method="post" action="" class="mt-32 flex flex-wrap gap-16">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        <button type="submit" class="button button-danger">Apagar</button>
        <a href="{$service_url}" class="button button-secondary">Cancelar</a>
    </form>
</div>
{/block}
