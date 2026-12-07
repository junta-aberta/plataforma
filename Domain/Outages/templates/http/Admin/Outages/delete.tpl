{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Cortes</a></p>
    {if isset($imported) && $imported}
    <h1 class="mt-16 text-2xl-bold">Recusar corte</h1>
    <p class="mt-16 max-w-prose text-m-regular">O corte de {Content->period start=$entity->starts_at end=$entity->ends_at} veio da E-REDES. Recusado, sai do site e não volta a ser importado; fica na lista da gestão.</p>
    <form method="post" action="" class="mt-32 flex flex-wrap gap-16">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        <button type="submit" class="button button-danger">Recusar</button>
        <a href="{$content_url}" class="button button-secondary">Cancelar</a>
    </form>
    {else}
    <h1 class="mt-16 text-2xl-bold">Apagar corte</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar o aviso de {$entity->kindLabel()|lower|escape} de {Content->period start=$entity->starts_at end=$entity->ends_at}.</p>
    {include file='Admin/shared/_delete_form.tpl'}
    {/if}
</div>
{/block}
