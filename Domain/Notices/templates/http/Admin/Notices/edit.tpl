{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Avisos</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar aviso{else}Novo aviso{/if}</h1>
    <div class="mt-24">
        {Form->open form='Notices.Notice/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='body'}
                {Form->render field='urgent'}
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Data do acontecimento</legend>
                    {Form->render field='occurs_from'}
                    {Form->render field='occurs_until'}
                </fieldset>
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Publicação no site</legend>
                    {Form->render field='starts_at'}
                    {Form->render field='ends_at'}
                </fieldset>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
