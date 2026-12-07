{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/farmacias">← Farmácias de serviço</a></p>
    <h1 class="admin-page-title">Origem da escala</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Aparece no site por baixo da escala, e a ligação é indicada quando a junta ainda não tem a farmácia de serviço do dia.</p>
    <div class="mt-24">
        {Form->open form='Pharmacies.PharmacySettings/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='source_name'}
                {Form->render field='source_url'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/farmacias" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
