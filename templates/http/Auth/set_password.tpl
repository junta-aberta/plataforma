{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Definir a palavra-passe</h1>

        {if $password_set}
        <p role="status" class="mt-24 border-l-8 border-success-700 bg-success-50 p-16 text-m-medium">A palavra-passe ficou definida.</p>
        <p class="mt-24"><a href="/entrar" class="button">Entrar</a></p>
        {elseif !$valid}
        <p role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">Este link já não é válido. Peça um novo à junta.</p>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Conta: {$email|escape}. Use pelo menos 12 caracteres; uma frase fácil de lembrar serve bem.</p>

        {if $error}
        <div id="password-error" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$error|escape}</div>
        {/if}

        <form method="post" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="email" value="{$email|escape}" autocomplete="username">
            <div>
                <label for="password" class="field-label">Nova palavra-passe</label>
                <input id="password" name="password" type="password" class="field" autocomplete="new-password" minlength="12" required{if $error} aria-describedby="password-error" aria-invalid="true"{/if}>
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Repita a palavra-passe</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" minlength="12" required>
            </div>
            <div>
                <button type="submit" class="button">Guardar</button>
            </div>
        </form>
        {/if}
    </div>
</div>
{/block}
