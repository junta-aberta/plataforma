{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/farmacias">← Farmácias de serviço</a></p>
    <h1 class="admin-page-title">Configuração da página</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A origem da escala aparece no fim da página da farmácia de serviço; o ponto da junta serve para a distância a cada farmácia.</p>
    <div class="mt-24">
        {Form->open form='Pharmacies.PharmacySettings/Main'}
            <div class="admin-form-fields">
                {Form->field name='source_name'}
                {Form->field name='source_url'}
                {Form->field name='junta_latitude'}
                {Form->field name='junta_longitude'}
                {Form->field name='night_advice'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/farmacias" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
