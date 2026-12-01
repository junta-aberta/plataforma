{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Notícias</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar notícia</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar a notícia «{$entity->title|escape}». Deixa de aparecer no site e não é possível recuperá-la.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
