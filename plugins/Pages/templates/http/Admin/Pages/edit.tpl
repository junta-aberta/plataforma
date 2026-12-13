{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Páginas</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar página{else}Nova página{/if}</h1>
    <div class="mt-24">
        {Form->open form='Pages.Page/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='body'}
                {include file='Admin/shared/_photos_field.tpl'}
                {Form->field name='menu_section'}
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
