{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Cemitérios</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar cemitério{else}Novo cemitério{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Cemetery.Cemetery/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='address'}
                {Form->render field='opening_hours'}
                {Form->render field='description'}
                {Form->render field='search_enabled'}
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
