{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $entity->id}/gestao/cemiterio/sepulturas/{$entity->id}{else}/gestao/cemiterio{/if}">← {if $entity->id}{$entity->label()|escape}{else}Cemitério{/if}</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar sepultura{else}Nova sepultura{/if}</h1>
    <div class="mt-24">
        {Form->open form='Cemetery.Plot/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='cemetery_id'}
                {Form->field name='section'}
                {Form->field name='number'}
                {Form->field name='type'}
                {Form->field name='status'}
                {Form->field name='notes'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{if $entity->id}/gestao/cemiterio/sepulturas/{$entity->id}{else}/gestao/cemiterio{/if}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
