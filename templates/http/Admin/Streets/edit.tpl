{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Ruas</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar rua{else}Nova rua{/if}</h1>
    <div class="mt-24">
        {Form->open form='Street/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='postal_code'}
                {Form->field name='locality'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
