{block name='content'}
<div class="conteudo py-48">
    <div class="flex flex-wrap items-start justify-between gap-16">
        <div>
            <h1 class="text-2xl-bold">Administração da plataforma</h1>
            <p class="mt-8 text-m-regular text-neutral-800">{$administrador->nome|escape}</p>
        </div>
        <form method="post" action="/plataforma/sair">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <button type="submit" class="botao">Sair</button>
        </form>
    </div>
    <p class="mt-24 text-m-regular text-neutral-800">A administração da plataforma ainda está em construção.</p>
</div>
{/block}
