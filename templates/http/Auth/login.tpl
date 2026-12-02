{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Entrar</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Área reservada da {$tenant->name|escape}.</p>

        {if $password_set}
        <p role="status" class="form-status mt-24">A palavra-passe ficou definida. Já pode entrar.</p>
        {/if}

        <div class="mt-24">
            {Form->open form='Auth/Login'}
                <div class="flex flex-col gap-24">
                    {Form->render field='form_error'}
                    {Form->render field='email'}
                    {Form->render field='password'}
                    <div>
                        <button type="submit" class="button">Entrar</button>
                    </div>
                </div>
            {Form->close}
        </div>
        <p class="mt-24 text-s-regular text-neutral-800">Não tem conta ou esqueceu-se da palavra-passe? <a href="/criar-conta">Criar conta ou recuperar o acesso</a>.</p>
    </div>
</div>
{/block}
