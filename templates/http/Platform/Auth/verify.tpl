{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Verificação em dois passos</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Escreva o código de 6 algarismos da sua aplicação de autenticação, ou um código de recuperação.</p>
        {if $error}
        <div id="code-error" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$error|escape}</div>
        {/if}
        <form method="post" action="/plataforma/verificar" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <div>
                <label for="code" class="field-label">Código</label>
                <input id="code" name="code" type="text" class="field" inputmode="numeric" autocomplete="one-time-code" required{if $error} aria-describedby="code-error" aria-invalid="true"{/if}>
            </div>
            <div><button type="submit" class="button">Verificar</button></div>
        </form>
    </div>
</div>
{/block}
