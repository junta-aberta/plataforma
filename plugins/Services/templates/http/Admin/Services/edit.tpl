{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}">← {if $entity->id}{$entity->title|escape}{else}Serviços{/if}</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar serviço{else}Novo serviço{/if}</h1>
    {if !$entity->id}<p class="mt-8 max-w-prose text-m-regular text-neutral-800">Depois de guardar, acrescente as perguntas do formulário online na página do serviço.</p>{/if}
    <div class="mt-24">
        {Form->open form='Services.Service/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='summary'}
                {Form->field name='description'}
                {Form->field name='required_documents'}
                {Form->field name='attendance'}
                {Form->field name='response_days'}
                {Form->field name='fee'}
                {Form->field name='fee_table'}
                {Form->field name='exemptions'}
                {Form->field name='request_mode'}
                {Form->field name='identity_check'}
                {Form->field name='witnesses'}
                {Form->field name='witness_fields'}
                {Form->field name='witnesses_registered'}
                {Form->field name='handled_in'}
                {Form->field name='external_system'}
                {Form->field name='issues_document'}
                {Form->field name='document_title'}
                {Form->field name='document_text'}
                {Form->field name='restricted'}
                {Form->field name='retention_months'}
                {Form->field name='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
