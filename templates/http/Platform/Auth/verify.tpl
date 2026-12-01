{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Verificação em dois passos</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Escreva o código de 6 algarismos da sua aplicação de autenticação, ou um código de recuperação.</p>
        <div class="mt-24">
            {Form->open form='Platform/Code'}
                <div class="flex flex-col gap-24">
                    {Form->render field='code'}
                    <div><button type="submit" class="button">Verificar</button></div>
                </div>
            {Form->close}
        </div>
    </div>
</div>
{/block}
