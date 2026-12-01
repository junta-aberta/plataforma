{block name='content'}
<div class="conteudo py-48">
    <div class="max-w-[560px]">
        <h1 class="text-2xl-bold">Configurar a verificação em dois passos</h1>
        {if $codigos}
        <p role="status" class="mt-24 border-l-8 border-success-700 bg-success-50 p-16 text-m-medium">A verificação em dois passos ficou ativa.</p>
        <h2 class="mt-32 text-l-bold">Códigos de recuperação</h2>
        <p class="mt-8 text-m-regular text-neutral-800">Guarde-os num sítio seguro. Cada um serve uma vez, se perder o acesso à aplicação. Não voltam a ser mostrados.</p>
        <ul class="mt-16 grid grid-cols-2 gap-8 font-mono text-m-regular">
            {foreach $codigos as $codigo}<li>{$codigo|escape}</li>{/foreach}
        </ul>
        <p class="mt-32"><a href="/plataforma" class="botao">Continuar</a></p>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">A verificação em dois passos é obrigatória. Leia o código QR com uma aplicação de autenticação (ou escreva a chave) e confirme com o código de 6 algarismos.</p>
        {if $configuracao}
        <img src="{$configuracao.qr}" alt="Código QR para a aplicação de autenticação" width="220" height="220" class="mt-24 h-[220px] w-[220px] border-2 border-neutral-200">
        <p class="mt-16 text-s-regular text-neutral-800">Chave: <code class="font-mono break-all">{$configuracao.segredo|escape}</code></p>
        {/if}
        {if $erro}
        <div id="erro-codigo" role="alert" class="mt-24 border-l-8 border-danger-700 bg-danger-50 p-16 text-m-medium">{$erro|escape}</div>
        {/if}
        <form method="post" action="/plataforma/configurar-2fa" class="mt-24 flex flex-col gap-24" novalidate>
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <div>
                <label for="codigo" class="campo-rotulo">Código</label>
                <input id="codigo" name="codigo" type="text" class="campo" inputmode="numeric" autocomplete="one-time-code" required{if $erro} aria-describedby="erro-codigo" aria-invalid="true"{/if}>
            </div>
            <div><button type="submit" class="botao">Confirmar</button></div>
        </form>
        {/if}
    </div>
</div>
{/block}
