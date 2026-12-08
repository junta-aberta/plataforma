{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}">← {if $entity->id}{$entity->name|escape}{else}Feiras e mercados{/if}</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar feira{else}Nova feira{/if}</h1>
    <div class="mt-24">
        {Form->open form='Markets.Market/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='summary'}
                {Form->field name='description'}
                {Form->field name='place'}
                {Form->field name='schedule'}
                {Form->field name='fee'}
                {Form->field name='applications_open'}
                {Form->field name='applications_until'}
                {Form->field name='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
