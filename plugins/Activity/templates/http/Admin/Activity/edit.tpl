{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Atividade da junta</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar trabalho{else}Registar trabalho{/if}</h1>
    <div class="mt-24">
        {Form->open form='Activity.ActivityEntry/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='category'}
                {Form->field name='done_on'}
                {Form->field name='place'}
                {Form->field name='body'}
                {include file='Admin/shared/_image_field.tpl'}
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
