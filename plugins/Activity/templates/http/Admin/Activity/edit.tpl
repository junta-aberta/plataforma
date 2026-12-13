{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Atividade da junta</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar trabalho{else}Registar trabalho{/if}</h1>
    {include file='shared/_flash.tpl'}
    {* The freguesia's Facebook page (Activity\Service\ActivityFacebook): posted
       once, when the entry is on the site; the result, outside the form. *}
    {if $entity->facebook_post_id}
    <p class="mt-16 text-s-regular">Publicado no Facebook a {Content->date value=$entity->facebook_posted_at format='datetime'}. <a href="https://www.facebook.com/{$entity->facebook_post_id|escape:'url'}" target="_blank" rel="noopener">Ver no Facebook<span class="sr-only"> (abre noutro separador)</span></a></p>
    {elseif $entity->facebook_error && $entity->facebook_share}
    <div class="callout is-warning is-compact mt-16">
        <p>Não foi publicado no Facebook: {$entity->facebook_error|escape}</p>
        {if $facebook_page && $is_on_site}
        <form method="post" action="{$content_url}/{$entity->id}/facebook" class="mt-8">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <button type="submit" class="admin-link-button">Tentar de novo</button>
        </form>
        {elseif !$facebook_page && $can_publish}
        <p class="mt-8">A página do Facebook não está ligada: o administrador da junta liga-a em Configuração, Facebook.</p>
        {/if}
    </div>
    {elseif $facebook_page && $entity->facebook_share && $is_on_site}
    <form method="post" action="{$content_url}/{$entity->id}/facebook" class="mt-16 text-s-regular">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        Ainda não foi publicado no Facebook. <button type="submit" class="admin-link-button">Publicar agora no Facebook</button>
    </form>
    {/if}
    <div class="mt-24">
        {Form->open form='Activity.ActivityEntry/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='category'}
                {Form->field name='done_on'}
                {Form->field name='place'}
                {Form->field name='body'}
                {include file='Admin/shared/_photos_field.tpl'}
                {Form->field name='published'}
                {if $facebook_page && !$entity->facebook_post_id && !$entity->facebook_error}{Form->field name='facebook_share'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
