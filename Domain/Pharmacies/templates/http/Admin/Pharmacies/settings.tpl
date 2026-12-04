{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/farmacias">← Farmácias de serviço</a></p>
    <h1 class="mt-16 text-2xl-bold">Origem da escala</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Aparece no site por baixo da escala, e a ligação é indicada quando a junta ainda não tem a farmácia de serviço do dia.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Pharmacies.PharmacySettings/Main'}
            <div class="flex flex-col gap-24">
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
