{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}/{$issue->id}">← {$issue->subject|escape}</a></p>
    <h1 class="admin-page-title">Apagar mensagem</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar a mensagem «{$issue->subject|escape}», que ainda não foi enviada. Não é possível recuperá-la.</p>
    {include file='Admin/shared/_delete_form.tpl'}
</div>
{/block}
