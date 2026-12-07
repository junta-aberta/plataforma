{block name='content'}
<div class="flex flex-col gap-16">
    <div>
        <p class="admin-breadcrumb"><a href="/gestao/noticias">Notícias</a> <span aria-hidden="true" class="admin-muted">›</span> <a href="{$content_url}">Categorias</a> <span aria-hidden="true" class="admin-muted">›</span></p>
        <h1 class="admin-page-title">{if $entity->id}Editar categoria{else}Nova categoria{/if}</h1>
    </div>
    <div class="max-w-prose">
        {Form->open form='News.NewsCategory/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
