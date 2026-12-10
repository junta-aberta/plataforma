{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Agenda</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar evento{else}Novo evento{/if}</h1>
    <div class="mt-24">
        {Form->open form='Events.Event/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='kind'}
                {Form->field name='location'}
                {Form->field name='starts_at'}
                {Form->field name='ends_at'}
                {Form->field name='description'}
                {include file='Admin/shared/_photos_field.tpl'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
