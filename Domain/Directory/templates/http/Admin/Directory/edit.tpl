{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Diretório</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar entrada{else}Nova entrada{/if}</h1>
    <div class="mt-24">
        {Form->open form='Directory.DirectoryEntry/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='category'}
                {Form->field name='name'}
                {Form->field name='description'}
                {Form->field name='address'}
                {Form->field name='phone'}
                {Form->field name='email'}
                {Form->field name='website'}
                {Form->field name='opening_hours'}
                {Form->field name='position'}
                {Form->field name='on_home'}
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
