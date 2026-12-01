{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Entrar</h1>
        <div class="mt-24">
            {Form->open form='Platform/Login'}
                <div class="flex flex-col gap-24">
                    {Form->render field='form_error'}
                    {Form->render field='email'}
                    {Form->render field='password'}
                    <div><button type="submit" class="button">Continuar</button></div>
                </div>
            {Form->close}
        </div>
    </div>
</div>
{/block}
