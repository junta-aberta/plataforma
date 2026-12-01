{block name='content'}
<div class="conteudo py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Verificação em dois passos</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Escreva o código de 6 algarismos da sua aplicação de autenticação, ou um código de recuperação.</p>
        {if $erro}
        <div id="erro-codigo" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$erro|escape}</div>
        {/if}
        <form method="post" action="/plataforma/verificar" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <div>
                <label for="codigo" class="campo-rotulo">Código</label>
                <input id="codigo" name="codigo" type="text" class="campo" inputmode="numeric" autocomplete="one-time-code" required{if $erro} aria-describedby="erro-codigo" aria-invalid="true"{/if}>
            </div>
            <div><button type="submit" class="botao">Verificar</button></div>
        </form>
    </div>
</div>
{/block}
