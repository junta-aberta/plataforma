{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Entrar</h1>
        {if $error}
        <div id="login-error" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$error|escape}</div>
        {/if}
        <form method="post" action="/plataforma/entrar" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <div>
                <label for="email" class="field-label">Email</label>
                <input id="email" name="email" type="email" class="field" autocomplete="username" required value="{$email|escape}"{if $error} aria-describedby="login-error"{/if}>
            </div>
            <div>
                <label for="password" class="field-label">Palavra-passe</label>
                <input id="password" name="password" type="password" class="field" autocomplete="current-password" required>
            </div>
            <div><button type="submit" class="button">Continuar</button></div>
        </form>
    </div>
</div>
{/block}
