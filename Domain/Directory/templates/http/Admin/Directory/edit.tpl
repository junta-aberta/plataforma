{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Diretório</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar entrada{else}Nova entrada{/if}</h1>
    <div class="mt-24">
        {Form->open form='Directory.DirectoryEntry/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='category'}
                {Form->render field='name'}
                {Form->render field='description'}
                {Form->render field='address'}
                {Form->render field='phone'}
                {Form->render field='email'}
                {Form->render field='website'}
                {Form->render field='opening_hours'}
                {Form->render field='position'}
                {Form->render field='on_home'}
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
