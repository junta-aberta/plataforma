{block name='content'}
<div class="flex flex-col gap-16">
    <div>
        <p class="admin-breadcrumb"><a href="/gestao/noticias">Notícias</a> <span aria-hidden="true" class="admin-muted">›</span> <a href="{$content_url}">Categorias</a> <span aria-hidden="true" class="admin-muted">›</span></p>
        <h1 class="admin-page-title">Apagar categoria</h1>
    </div>
    <p class="max-w-prose">Vai apagar a categoria «{$entity->name|escape}».{if $news_count == 1} A notícia que a tem fica sem categoria.{elseif $news_count > 1} As {$news_count} notícias que a têm ficam sem categoria.{/if}</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
