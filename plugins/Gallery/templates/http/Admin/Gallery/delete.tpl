{block name='content'}
<div class="content">
    {$photoCount = $entity->allPhotos()|count}
    <p class="admin-breadcrumb"><a href="{$content_url}/{$entity->id}/editar">← {$entity->title|escape}</a></p>
    <h1 class="admin-page-title">Apagar álbum</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o álbum «{$entity->title|escape}»{if $photoCount == 1} e a sua fotografia{elseif $photoCount > 1} e as suas {$photoCount} fotografias{/if}. Deixa de aparecer no site e não é possível recuperá-lo.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
