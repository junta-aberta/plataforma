{block name='content'}
<div class="flex flex-col gap-16">
    <div>
        <p class="admin-breadcrumb"><a href="{$content_url}">Notícias</a> <span aria-hidden="true" class="admin-muted">›</span></p>
        <h1 class="admin-page-title">{if $entity->id}Editar notícia{else}Nova notícia{/if}</h1>
    </div>
    {Form->open form='News.NewsItem/Main'}
        <div class="flex flex-col gap-16">
            {Form->render field='form_error'}
            <div class="admin-editor">
                <div class="flex min-w-0 flex-col gap-24">
                    <div class="admin-editor-title">{Form->render field='title'}</div>
                    {Form->render field='body'}
                    {Form->render field='summary'}
                </div>
                <aside aria-label="Publicação e imagem" class="flex flex-col gap-16">
                    <section class="admin-box" aria-labelledby="news-publish-title">
                        <h2 id="news-publish-title" class="admin-box-title">Publicar</h2>
                        <div class="admin-box-body">
                            {Form->render field='published_at'}
                        </div>
                        <div class="admin-box-foot">
                            {if $entity->id}<a href="{$content_url}/{$entity->id}/apagar" class="admin-danger-link text-s-regular">Apagar</a>{else}<a href="{$content_url}" class="text-s-regular">Cancelar</a>{/if}
                            <button type="submit" class="button">Guardar</button>
                        </div>
                    </section>
                    <section class="admin-box" aria-label="Imagem">
                        <div class="admin-box-body">
                            {include file='Admin/shared/_image_field.tpl' image_legend='Imagem de destaque'}
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    {Form->close}
</div>
{/block}
