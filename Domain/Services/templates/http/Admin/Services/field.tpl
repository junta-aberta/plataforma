{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$service_url}">← {$service->title|escape}</a></p>
    <h1 class="admin-page-title">{if $field->id}Editar pergunta{else}Nova pergunta{/if}</h1>
    <div class="mt-24">
        {Form->open form='Services.ServiceField/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='label'}
                {Form->render field='type'}
                {Form->render field='options'}
                {Form->render field='description'}
                {Form->render field='required'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$service_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
