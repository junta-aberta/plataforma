{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/utilizadores">← Utilizadores</a></p>
    <h1 class="admin-page-title">{if $account}{$account->name|escape}{else}Nova conta de gestão{/if}</h1>
    <div class="mt-24">
        {Form->open form='User/Staff'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='email'}
                {Form->field name='role'}
                {Form->field name='permissions'}
                {if $account}{Form->field name='active'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">{if $account}Guardar{else}Criar a conta{/if}</button>
                    <a href="/gestao/utilizadores" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
