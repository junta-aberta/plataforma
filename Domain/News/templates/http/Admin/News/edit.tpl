{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Notícias</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar notícia{else}Nova notícia{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='News.NewsItem/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='summary'}
                {Form->render field='body'}
                {include file='Admin/shared/_image_field.tpl'}
                {Form->render field='published_at'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
