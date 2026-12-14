{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Entrar</h1>
        <div class="mt-24">
            {Form->open form='Platform/Login'}
                <div class="form-fields">
                    {Form->field name='email'}
                    {Form->field name='password'}
                    <div><button type="submit" class="button">Continuar</button></div>
                </div>
            {Form->close}
        </div>
    </div>
</div>
{/block}
