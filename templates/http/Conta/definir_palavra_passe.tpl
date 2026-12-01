{block name='content'}
<div class="conteudo py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Definir a palavra-passe</h1>

        {if $definida}
        <p role="status" class="mt-24 border-l-8 border-success-700 bg-success-50 p-16 text-m-medium">A palavra-passe ficou definida.</p>
        <p class="mt-24"><a href="/entrar" class="botao">Entrar</a></p>
        {elseif !$valido}
        <p role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">Este link já não é válido. Peça um novo à junta.</p>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Conta: {$email|escape}. Use pelo menos 12 caracteres; uma frase fácil de lembrar serve bem.</p>

        {if $erro}
        <div id="erro-palavra-passe" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$erro|escape}</div>
        {/if}

        <form method="post" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="email" value="{$email|escape}" autocomplete="username">
            <div>
                <label for="palavra_passe" class="campo-rotulo">Nova palavra-passe</label>
                <input id="palavra_passe" name="palavra_passe" type="password" class="campo" autocomplete="new-password" minlength="12" required{if $erro} aria-describedby="erro-palavra-passe" aria-invalid="true"{/if}>
            </div>
            <div>
                <label for="confirmacao" class="campo-rotulo">Repita a palavra-passe</label>
                <input id="confirmacao" name="confirmacao" type="password" class="campo" autocomplete="new-password" minlength="12" required>
            </div>
            <div>
                <button type="submit" class="botao">Guardar</button>
            </div>
        </form>
        {/if}
    </div>
</div>
{/block}
