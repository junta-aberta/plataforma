{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Cemitérios</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar cemitério{else}Novo cemitério{/if}</h1>
    <div class="mt-24">
        {Form->open form='Cemetery.Cemetery/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='address'}
                {if $entity->id}<p class="text-m-regular">O horário, os dias especiais e os feriados estão em <a href="{$content_url}/{$entity->id}/horario">Horário do cemitério</a>.</p>{/if}
                {Form->field name='description'}
                {Form->field name='search_enabled'}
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
