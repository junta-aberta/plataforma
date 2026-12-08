{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Documentos</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar documento{else}Novo documento{/if}</h1>
    <div class="mt-24">
        {Form->open form='Documents.Document/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='title'}
                {Form->field name='category'}
                {Form->field name='description'}
                {Form->field name='file'}
                {Form->field name='published_at'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
