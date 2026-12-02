{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}">← {if $entity->id}{$entity->title|escape}{else}Serviços{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar serviço{else}Novo serviço{/if}</h1>
    {if !$entity->id}<p class="mt-8 max-w-prose text-m-regular text-neutral-800">Depois de guardar, acrescente as perguntas do formulário online na página do serviço.</p>{/if}
    <div class="mt-32 max-w-prose">
        {Form->open form='Services.Service/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='summary'}
                {Form->render field='description'}
                {Form->render field='required_documents'}
                {Form->render field='attendance'}
                {Form->render field='response_days'}
                {Form->render field='fee'}
                {Form->render field='request_mode'}
                {Form->render field='identity_check'}
                {Form->render field='witnesses'}
                {Form->render field='witness_fields'}
                {Form->render field='witnesses_registered'}
                {Form->render field='handled_in'}
                {Form->render field='external_system'}
                {Form->render field='issues_document'}
                {Form->render field='document_title'}
                {Form->render field='document_text'}
                {Form->render field='restricted'}
                {Form->render field='retention_months'}
                {Form->render field='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
