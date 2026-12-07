{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}">← {if $entity->id}{$entity->name|escape}{else}Hortas comunitárias{/if}</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar horta{else}Nova horta{/if}</h1>
    <div class="mt-24">
        {Form->open form='Allotments.Garden/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='address'}
                {Form->render field='description'}
                {Form->render field='rules'}
                {Form->render field='watering'}
                {Form->render field='fee'}
                {Form->render field='applications_open'}
                {Form->render field='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
