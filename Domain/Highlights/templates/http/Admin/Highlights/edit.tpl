{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Destaques</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar destaque{else}Novo destaque{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Highlights.Highlight/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='label'}
                {Form->render field='subtitle'}
                {Form->render field='link_url'}
                {include file='Admin/shared/_image_field.tpl'}
                {Form->render field='featured'}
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
