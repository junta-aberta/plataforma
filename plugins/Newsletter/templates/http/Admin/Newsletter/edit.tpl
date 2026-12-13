{* A message of the junta to the subscribers (new or not sent yet): to whom,
   the subject, the text and an optional page of the site. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $issue}{$content_url}/{$issue->id}{else}{$content_url}{/if}">← {if $issue}{$issue->subject|escape}{else}Alertas e newsletter{/if}</a></p>
    <h1 class="admin-page-title">{if $issue}Editar mensagem{else}Nova mensagem aos inscritos{/if}</h1>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Depois de guardar, vê como fica, envia um teste para o seu email e, por fim, envia-a.</p>
    <div class="mt-24">
        {Form->open form='Newsletter.Message/Main'}
            <div class="admin-form-fields">
                {Form->field name='list'}
                {Form->field name='subject'}
                {Form->field name='body'}
                {Form->field name='url'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{if $issue}{$content_url}/{$issue->id}{else}{$content_url}{/if}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
