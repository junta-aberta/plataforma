{block name='content'}
<div class="conteudo py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Entrar</h1>
        {if $erro}
        <div id="erro-login" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$erro|escape}</div>
        {/if}
        <form method="post" action="/plataforma/entrar" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <div>
                <label for="email" class="campo-rotulo">Email</label>
                <input id="email" name="email" type="email" class="campo" autocomplete="username" required value="{$email|escape}"{if $erro} aria-describedby="erro-login"{/if}>
            </div>
            <div>
                <label for="palavra_passe" class="campo-rotulo">Palavra-passe</label>
                <input id="palavra_passe" name="palavra_passe" type="password" class="campo" autocomplete="current-password" required>
            </div>
            <div><button type="submit" class="botao">Continuar</button></div>
        </form>
    </div>
</div>
{/block}
