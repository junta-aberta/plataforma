{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Agenda</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar evento{else}Novo evento{/if}</h1>
    <div class="mt-24">
        {Form->open form='Events.Event/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='kind'}
                {Form->render field='location'}
                {Form->render field='starts_at'}
                {Form->render field='ends_at'}
                {Form->render field='description'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
