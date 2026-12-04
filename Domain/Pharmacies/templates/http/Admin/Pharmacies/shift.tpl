{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/farmacias">← Farmácias de serviço</a></p>
    <h1 class="mt-16 text-2xl-bold">{$heading|escape}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Pharmacies.PharmacyShift/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='pharmacy_id'}
                {Form->render field='starts_on'}
                {Form->render field='ends_on'}
                {Form->render field='notes'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/farmacias" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
