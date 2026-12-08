{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Avisos</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar aviso{else}Novo aviso{/if}</h1>
    <div class="mt-24">
        {Form->open form='Notices.Notice/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='title'}
                {Form->field name='body'}
                {Form->field name='urgent'}
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Data do acontecimento</legend>
                    {Form->field name='occurs_from'}
                    {Form->field name='occurs_until'}
                </fieldset>
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Publicação no site</legend>
                    {Form->field name='starts_at'}
                    {Form->field name='ends_at'}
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
