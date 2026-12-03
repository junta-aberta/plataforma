{* Invitation of a management account of a freguesia (by omission, its junta
   admin). *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/plataforma/freguesias/{$tenant->id}">← {$tenant->name|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">Convidar uma conta de gestão</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A pessoa recebe um email da {$tenant->name|escape} com um link para escolher a palavra-passe. Se o email já tiver conta no site da freguesia, essa conta passa a ter acesso à gestão.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='User/Staff'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='email'}
                {Form->render field='role'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Enviar o convite</button>
                    <a href="/plataforma/freguesias/{$tenant->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
