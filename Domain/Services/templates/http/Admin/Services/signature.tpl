{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/servicos">← Serviços</a></p>
    <h1 class="admin-page-title">Assinatura dos documentos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Quem assina os atestados e as declarações emitidos a partir de agora. A assinatura digitalizada fica guardada como ficheiro privado e só aparece nos PDF.</p>
    <div class="mt-24">
        {Form->open form='Services.Signature/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='signatory_name'}
                {Form->render field='signatory_role'}
                {Form->render field='signature'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/servicos" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
