{* Identification of a freguesia (the platform's part of its data). *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/freguesias/{$tenant->id}">← {$tenant->name|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">Editar dados</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Mudar o domínio muda o endereço do site e dos links dos emails já enviados; o domínio antigo deixa de responder.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Platform/Tenant'}
            <div class="flex flex-col gap-24">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='domain'}
                {Form->field name='slug'}
                {Form->field name='concelho'}
                {Form->field name='distrito'}
                {Form->field name='concelho_code'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/freguesias/{$tenant->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
