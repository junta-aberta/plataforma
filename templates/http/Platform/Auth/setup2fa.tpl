{block name='content'}
<div class="content py-48">
    <div class="max-w-[560px]">
        <h1 class="text-2xl-bold">Configurar a verificação em dois passos</h1>
        {if $recovery_codes}
        <p role="status" class="form-status mt-24">A verificação em dois passos ficou ativa.</p>
        <h2 class="mt-32 text-l-bold">Códigos de recuperação</h2>
        <p class="mt-8 text-m-regular text-neutral-800">Guarde-os num sítio seguro. Cada um serve uma vez, se perder o acesso à aplicação. Não voltam a ser mostrados.</p>
        <ul class="mt-16 grid grid-cols-2 gap-8 font-mono text-m-regular">
            {foreach $recovery_codes as $recovery_code}<li>{$recovery_code|escape}</li>{/foreach}
        </ul>
        <p class="mt-32"><a href="/plataforma" class="button">Continuar</a></p>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">A verificação em dois passos é obrigatória. Leia o código QR com uma aplicação de autenticação (ou escreva a chave) e confirme com o código de 6 algarismos.</p>
        {if $setup}
        <img src="{$setup.qr}" alt="Código QR para a aplicação de autenticação" width="220" height="220" class="mt-24 h-[220px] w-[220px] border-2 border-neutral-200">
        <p class="mt-16 text-s-regular text-neutral-800">Chave: <code class="font-mono break-all">{$setup.secret|escape}</code></p>
        {/if}
        <div class="mt-24">
            {Form->open form='Platform/Code'}
                <div class="flex flex-col gap-24">
                    {Form->render field='code'}
                    <div><button type="submit" class="button">Confirmar</button></div>
                </div>
            {Form->close}
        </div>
        {/if}
    </div>
</div>
{/block}
