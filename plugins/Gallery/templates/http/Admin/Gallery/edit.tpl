{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Galeria</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar álbum{else}Novo álbum{/if}</h1>
    <div class="mt-24">
        {Form->open form='Gallery.GalleryAlbum/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='taken_on'}
                {Form->field name='description'}
                {include file='Admin/shared/_photos_field.tpl'}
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
