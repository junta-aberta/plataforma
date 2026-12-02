{block name='content'}
<div class="content py-48">
    <div class="max-w-[480px]">
        <h1 class="text-2xl-bold">Criar conta ou recuperar o acesso</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Com uma conta pode pedir atestados e acompanhar os seus pedidos. Indique o seu nome e email: enviamos-lhe um link para escolher a palavra-passe. Se já tem conta, o link serve para escolher uma nova.</p>

        <div class="mt-24">
            {Form->open form='Auth/Register'}
                <div class="flex flex-col gap-24">
                    {Form->render field='form_error'}
                    {Form->render field='name'}
                    {Form->render field='email'}
                    <div>
                        <button type="submit" class="button">Enviar o link</button>
                    </div>
                </div>
            {Form->close}
        </div>
        <p class="mt-24 text-s-regular text-neutral-800">Já tem palavra-passe? <a href="/entrar">Entrar</a>.</p>
    </div>
</div>
{/block}
