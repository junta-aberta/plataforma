{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Definir a palavra-passe</h1>

        {if !$valid}
        <p role="alert" class="form-alert mt-24">Este link já não é válido. <a href="/criar-conta">Peça um novo</a>.</p>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Conta: {$email|escape}. Use pelo menos 12 caracteres; uma frase fácil de lembrar serve bem.</p>

        <div class="mt-24">
            {Form->open form='Auth/SetPassword'}
                <div class="flex flex-col gap-24">
                    {Form->render field='form_error'}
                    {Form->render field='password'}
                    {Form->render field='password_confirmation'}
                    <div>
                        <button type="submit" class="button">Guardar</button>
                    </div>
                </div>
            {Form->close}
        </div>
        {/if}
    </div>
</div>
{/block}
