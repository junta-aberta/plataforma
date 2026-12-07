{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Destaques</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar destaque{else}Novo destaque{/if}</h1>
    <div class="mt-24">
        {Form->open form='Highlights.Highlight/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='label'}
                {Form->render field='subtitle'}
                {Form->render field='link_url'}
                {include file='Admin/shared/_image_field.tpl'}
                {Form->render field='featured'}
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
